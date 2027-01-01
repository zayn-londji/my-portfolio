<?php

namespace Tests\Feature;

use App\Filament\Pages\MediaLibrary;
use App\Models\User;
use App\Services\MediaLibraryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Storage::disk('public')->deleteDirectory('media-test');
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
}
