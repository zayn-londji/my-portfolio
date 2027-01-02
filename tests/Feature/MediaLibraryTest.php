<?php

namespace Tests\Feature;

use App\Filament\Pages\MediaLibrary;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Models\Course;
use App\Models\User;
use App\Services\MediaLibraryService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use DatabaseTransactions;

    private ?string $mirroredTestAsset = null;

    protected function tearDown(): void
    {
        Storage::disk('public')->deleteDirectory('media-test');
        if ($this->mirroredTestAsset !== null) {
            Storage::disk('public')->delete($this->mirroredTestAsset);
            $this->mirroredTestAsset = null;
        }
        parent::tearDown();
    }

    public function test_admin_can_access_media_library_and_guest_is_redirected(): void
    {
        $mediaLibraryUrl = '/'.config('app.admin_path').'/media-library';

        $this->get($mediaLibraryUrl)->assertRedirect();

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)
            ->get($mediaLibraryUrl)
            ->assertOk()
            ->assertSee('Médiathèque');
    }

    public function test_service_lists_public_images_svgs_and_storage_files_and_excludes_private_or_code_files(): void
    {
        Storage::disk('public')->put('media-test/sample-guide.pdf', '%PDF-1.4 test');
        Storage::disk('public')->put('media-test/evil.php', '<?php echo 1;');

        $service = app(MediaLibraryService::class);
        $all = $service->listAll();

        $this->assertGreaterThan(0, $all['stats']['images']);
        $this->assertGreaterThan(0, $all['stats']['svgs']);
        $this->assertGreaterThanOrEqual(1, $all['stats']['pdfs']);

        $names = array_column($all['items'], 'name');
        $this->assertContains('sample-guide.pdf', $names);
        $this->assertNotContains('evil.php', $names);

        foreach ($all['items'] as $item) {
            $this->assertStringNotContainsString('private', $item['folder']);
            $this->assertNotSame('PHP', $item['extension']);
        }

        $svgs = $service->listAll(type: 'svg', source: 'public_assets');
        $this->assertNotEmpty($svgs['items']);
        foreach ($svgs['items'] as $item) {
            $this->assertSame('svg', $item['type']);
            $this->assertFalse($item['deletable']);
        }

        $searchPdf = $service->listAll(type: 'pdf', search: 'sample-guide');
        $this->assertCount(1, $searchPdf['items']);
        $this->assertTrue($searchPdf['items'][0]['deletable']);
    }

    public function test_livewire_uploads_valid_image_and_pdf_and_deletes_storage_file(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $service = app(MediaLibraryService::class);

        $image = UploadedFile::fake()->image('capture-serp.png', 640, 360);
        $pdf = UploadedFile::fake()->create('brochure-client.pdf', 120, 'application/pdf');

        Livewire::actingAs($admin)
            ->test(MediaLibrary::class)
            ->set('uploadDirectory', 'media-test')
            ->set('uploads', [$image, $pdf])
            ->call('saveUploads')
            ->assertHasNoErrors()
            ->assertSet('showUploader', false);

        $this->assertTrue(Storage::disk('public')->exists('media-test/capture-serp.png'));
        $this->assertTrue(Storage::disk('public')->exists('media-test/brochure-client.pdf'));

        $pdfId = MediaLibraryService::encodeId('storage', 'media-test/brochure-client.pdf');

        Livewire::actingAs($admin)
            ->test(MediaLibrary::class)
            ->call('selectItem', $pdfId)
            ->assertSee('Détails du fichier')
            ->assertSee('brochure-client.pdf')
            ->call('deleteSelected')
            ->assertSet('selectedId', null);

        $this->assertFalse(Storage::disk('public')->exists('media-test/brochure-client.pdf'));
        $this->assertNotNull($service->findById(MediaLibraryService::encodeId('storage', 'media-test/capture-serp.png')));
    }

    public function test_svg_with_script_and_disallowed_extensions_are_rejected(): void
    {
        $service = app(MediaLibraryService::class);

        $badSvg = UploadedFile::fake()->createWithContent(
            'xss.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        try {
            $service->upload($badSvg, 'media-test');
            $this->fail('Expected SVG with <script> to be rejected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('SVG', $e->getMessage());
        }

        $badPhp = UploadedFile::fake()->createWithContent('shell.php', '<?php phpinfo();');

        try {
            $service->upload($badPhp, 'media-test');
            $this->fail('Expected PHP file upload to be rejected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Format', $e->getMessage());
        }
    }

    public function test_public_static_assets_cannot_be_deleted_and_path_traversal_is_blocked(): void
    {
        $service = app(MediaLibraryService::class);

        $assetItem = $service->listAll(type: 'svg', source: 'public_assets')['items'][0];
        $this->assertFalse($service->deleteById($assetItem['id']));
        $this->assertTrue(is_file(public_path($assetItem['path'])));

        $traversalId = MediaLibraryService::encodeId('storage', '../private/secret.pdf');
        $this->assertNull(MediaLibraryService::decodeId($traversalId));
        $this->assertNull($service->findById($traversalId));
        $this->assertFalse($service->deleteById($traversalId));
    }

    public function test_picker_items_filtering_and_idempotent_public_disk_mirror(): void
    {
        Storage::disk('public')->put('media-test/guide.pdf', '%PDF-1.4 test');
        $fakePng = UploadedFile::fake()->image('picker-filter.png', 120, 120);
        Storage::disk('public')->putFileAs('media-test', $fakePng, 'picker-filter.png');

        $service = app(MediaLibraryService::class);

        $imagesOnly = $service->listPickerItems(includeSvg: false);
        $this->assertNotEmpty($imagesOnly['items']);
        foreach ($imagesOnly['items'] as $item) {
            $this->assertSame('image', $item['type']);
        }
        $this->assertNotContains('guide.pdf', array_column($imagesOnly['items'], 'name'));

        $imagesAndSvg = $service->listPickerItems(includeSvg: true);
        $types = array_unique(array_column($imagesAndSvg['items'], 'type'));
        $this->assertContains('image', $types);
        $this->assertContains('svg', $types);
        $this->assertNotContains('guide.pdf', array_column($imagesAndSvg['items'], 'name'));

        // Storage item returns its existing relative path directly without copying
        $storageId = MediaLibraryService::encodeId('storage', 'media-test/picker-filter.png');
        $this->assertSame('media-test/picker-filter.png', $service->ensureOnPublicDisk($storageId));

        // Public static asset is mirrored idempotently into _assets-mirror/ and hidden from listings
        $publicAsset = collect($imagesOnly['items'])->firstWhere('source', 'public_assets');
        $this->assertNotNull($publicAsset);

        $mirrorFirst = $service->ensureOnPublicDisk($publicAsset['id']);
        $mirrorSecond = $service->ensureOnPublicDisk($publicAsset['id']);
        $this->mirroredTestAsset = $mirrorFirst;

        $this->assertNotNull($mirrorFirst);
        $this->assertSame($mirrorFirst, $mirrorSecond);
        $this->assertStringStartsWith(MediaLibraryService::MIRROR_DIR.'/', $mirrorFirst);
        $this->assertTrue(Storage::disk('public')->exists($mirrorFirst));

        $afterMirrorAll = $service->listAll();
        foreach ($afterMirrorAll['items'] as $item) {
            $this->assertStringNotContainsString(MediaLibraryService::MIRROR_DIR, $item['path']);
        }
        $afterMirrorPicker = $service->listPickerItems(includeSvg: false);
        foreach ($afterMirrorPicker['items'] as $item) {
            $this->assertStringNotContainsString(MediaLibraryService::MIRROR_DIR, $item['path']);
        }
    }

    public function test_media_picker_actions_work_in_posts_courses_and_case_studies_forms(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $adminPath = '/'.config('app.admin_path');

        $demoImage = UploadedFile::fake()->image('picker-demo.png', 320, 180);
        Storage::disk('public')->putFileAs('media-test', $demoImage, 'picker-demo.png');
        $demoId = MediaLibraryService::encodeId('storage', 'media-test/picker-demo.png');

        foreach ([
            $adminPath.'/posts/create',
            $adminPath.'/courses/create',
            $adminPath.'/case-studies/create',
            $adminPath.'/proposal-proofs/create',
            $adminPath.'/proposals/create',
            $adminPath.'/site-settings',
            $adminPath.'/seo-manager',
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('Choisir dans la médiathèque');
        }

        // CourseForm: pickMedia_cover_image sets relative URL and public /formations displays it
        Livewire::actingAs($admin)
            ->test(CreateCourse::class)
            ->callAction(
                TestAction::make('pickMedia_cover_image')->schemaComponent('cover_image', schema: 'form'),
                data: ['selected_media_id' => $demoId],
            )
            ->assertHasNoActionErrors()
            ->assertSet('data.cover_image', '/storage/media-test/picker-demo.png');

        Course::create([
            'slug' => 'formation-picker-test',
            'title' => 'Formation Picker Test',
            'description' => 'Vérification couverture choisie depuis la médiathèque.',
            'cover_image' => '/storage/media-test/picker-demo.png',
            'is_published' => true,
            'price_cents' => 0,
            'price_xaf' => 0,
        ]);

        $this->get('/formations')
            ->assertOk()
            ->assertSee('/storage/media-test/picker-demo.png', false);

        // PostForm: pickMedia_cover_image sets FileUpload state and auto-fills empty cover_image_alt
        $component = Livewire::actingAs($admin)
            ->test(CreatePost::class)
            ->callAction(
                TestAction::make('pickMedia_cover_image')->schemaComponent('cover_image', schema: 'form'),
                data: ['selected_media_id' => $demoId],
            )
            ->assertHasNoActionErrors();

        $coverState = $component->get('data.cover_image');
        $this->assertContains('media-test/picker-demo.png', array_values((array) $coverState));
        $this->assertSame('Picker Demo', $component->get('data.cover_image_alt'));
    }
}
