<?php

namespace Tests\Feature;

use App\Livewire\CvStudioEditor;
use App\Models\CaseStudy;
use App\Models\Resume;
use App\Models\User;
use App\Services\Cv\CvPdfExportService;
use App\Services\Cv\CvSchemaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CvStudioTest extends TestCase
{
    use DatabaseTransactions;

    private function makeResume(User $user, array $overrides = []): Resume
    {
        $schema = app(CvSchemaService::class);
        $template = $overrides['template'] ?? 'executive';
        $locale = $overrides['locale'] ?? 'fr';

        return Resume::create(array_merge([
            'user_id' => $user->id,
            'title' => 'CV Test Dirigeant',
            'locale' => $locale,
            'template' => $template,
            'is_master' => false,
            'basics' => $schema->defaultBasics($user),
            'sections' => $schema->defaultSections($locale),
            'design' => $schema->defaultDesign($template),
        ], $overrides));
    }

    public function test_unauthorized_member_cannot_access_cv_studio_or_see_dashboard_block(): void
    {
        $member = User::factory()->create([
            'is_admin' => false,
            'cv_studio_enabled' => false,
        ]);

        $this->actingAs($member)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertDontSee('Mon Studio CV');

        $this->actingAs($member)
            ->get(route('cv.index'))
            ->assertForbidden();

        $otherOwner = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($otherOwner);

        $this->actingAs($member)
            ->get(route('cv.studio', $resume))
            ->assertForbidden();
    }

    public function test_expired_member_access_is_denied(): void
    {
        $member = User::factory()->create([
            'is_admin' => false,
            'cv_studio_enabled' => true,
            'cv_studio_expires_at' => now()->subDay(),
        ]);

        $this->actingAs($member)
            ->get(route('cv.index'))
            ->assertForbidden();
    }

    public function test_authorized_member_respects_quota_and_sees_dashboard_block(): void
    {
        $member = User::factory()->create([
            'is_admin' => false,
            'cv_studio_enabled' => true,
            'cv_studio_max_resumes' => 1,
            'cv_studio_expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($member)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Mon Studio CV');

        $this->actingAs($member)
            ->get(route('cv.index'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // First creation succeeds
        $this->actingAs($member)
            ->post(route('cv.store'), [
                'title' => 'Mon Premier CV',
                'template' => 'executive',
                'locale' => 'fr',
            ])
            ->assertRedirect();

        $this->assertSame(1, $member->resumes()->count());

        // Second creation is blocked by quota
        $this->actingAs($member)
            ->post(route('cv.store'), [
                'title' => 'CV Dépassant Quota',
                'template' => 'harvard-ats',
                'locale' => 'fr',
            ])
            ->assertForbidden();
    }

    public function test_strict_isolation_between_two_authorized_members(): void
    {
        Storage::fake('local');

        $memberA = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true, 'cv_studio_max_resumes' => 5]);
        $memberB = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true, 'cv_studio_max_resumes' => 5]);

        $photoPath = 'cv-photos/'.$memberA->id.'/avatar.png';
        Storage::disk('local')->put($photoPath, UploadedFile::fake()->image('avatar.png', 100, 100)->get());

        $resumeA = $this->makeResume($memberA, ['photo_path' => $photoPath]);

        $this->actingAs($memberB)->get(route('cv.studio', $resumeA))->assertForbidden();
        $this->actingAs($memberB)->get(route('cv.photo', $resumeA))->assertForbidden();
        $this->actingAs($memberB)->get(route('cv.print', $resumeA))->assertForbidden();
        $this->actingAs($memberB)->get(route('cv.export.pdf', $resumeA))->assertForbidden();
        $this->actingAs($memberB)->get(route('cv.export.json', $resumeA))->assertForbidden();
        $this->actingAs($memberB)->get(route('cv.export.txt', $resumeA))->assertForbidden();
        $this->actingAs($memberB)->post(route('cv.duplicate', $resumeA))->assertForbidden();
        $this->actingAs($memberB)->delete(route('cv.destroy', $resumeA))->assertForbidden();

        // Owner A can access their photo
        $this->actingAs($memberA)->get(route('cv.photo', $resumeA))->assertOk();
    }

    public function test_all_nine_templates_render_with_and_without_photo_and_noindex_header(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['is_admin' => true]);
        $schema = app(CvSchemaService::class);
        $templates = array_keys($schema->templates());

        $this->assertCount(9, $templates);

        $photoPath = 'cv-photos/'.$admin->id.'/portrait.png';
        Storage::disk('local')->put($photoPath, UploadedFile::fake()->image('portrait.png', 200, 240)->get());

        $resume = $this->makeResume($admin, [
            'photo_path' => $photoPath,
            'basics' => array_merge($schema->defaultBasics($admin), [
                'full_name' => 'Zayn LONDJI',
                'headline' => 'Stratège Digital & CMO',
                'kpis' => [['value' => '+180%', 'label' => 'Trafic']],
            ]),
        ]);

        foreach ($templates as $tpl) {
            // Without photo: zero empty photo wrapper or <img>
            $resume->update([
                'template' => $tpl,
                'design' => array_merge($schema->defaultDesign($tpl), ['show_photo' => false]),
            ]);

            $this->actingAs($admin)
                ->get(route('cv.print', $resume))
                ->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
                ->assertSee('cv-tpl-'.$tpl)
                ->assertSee('cv-no-photo')
                ->assertDontSee('class="cv-tr-photo-col"', false)
                ->assertDontSee('class="cv-photo', false)
                ->assertSee('Zayn LONDJI');

            // With photo enabled
            $resume->update([
                'design' => array_merge($schema->defaultDesign($tpl), ['show_photo' => true]),
            ]);

            $this->actingAs($admin)
                ->get(route('cv.print', $resume))
                ->assertOk()
                ->assertSee('cv-has-photo')
                ->assertSee('data:image/png;base64,');
        }
    }

    public function test_json_and_txt_export_and_native_and_json_resume_import(): void
    {
        $member = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true, 'cv_studio_max_resumes' => 5]);
        $resume = $this->makeResume($member, ['title' => 'CV Export Test']);

        // Native JSON export
        $jsonResp = $this->actingAs($member)
            ->get(route('cv.export.json', $resume))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $payload = json_decode($jsonResp->getContent(), true);
        $this->assertSame('zayn-cv/v1', $payload['schema']);

        // Re-import native JSON
        $this->actingAs($member)
            ->post(route('cv.import'), ['json_text' => $jsonResp->getContent()])
            ->assertRedirect();

        // Import standard JSON Resume
        $jsonResume = json_encode([
            'basics' => [
                'name' => 'Claire Martin',
                'label' => 'Head of Growth',
                'email' => 'claire@example.com',
                'summary' => 'Spécialiste acquisition B2B.',
                'location' => ['city' => 'Paris', 'countryCode' => 'FR'],
            ],
            'work' => [[
                'name' => 'Acme SaaS',
                'position' => 'Growth Lead',
                'startDate' => '2022-03-01',
                'highlights' => ['Doublé le MRR en 14 mois'],
            ]],
            'skills' => [[
                'name' => 'Acquisition',
                'keywords' => ['SEO', 'Google Ads'],
            ]],
        ]);

        $this->actingAs($member)
            ->post(route('cv.import'), ['json_text' => $jsonResume])
            ->assertRedirect();

        $imported = Resume::where('user_id', $member->id)->where('title', 'CV — Claire Martin')->firstOrFail();
        $this->assertSame('Head of Growth', $imported->basics['headline']);

        // ATS plain text export
        $this->actingAs($member)
            ->get(route('cv.export.txt', $imported))
            ->assertOk()
            ->assertSee('CLAIRE MARTIN')
            ->assertSee('Acme SaaS');
    }

    public function test_mpdf_is_default_driver_and_generates_real_pdf_for_all_nine_templates(): void
    {
        Storage::fake('local');
        config(['cv.pdf_driver' => 'mpdf']);

        $this->assertSame('mpdf', app(CvPdfExportService::class)->activeDriver());

        $admin = User::factory()->create(['is_admin' => true]);
        $schema = app(CvSchemaService::class);
        $photoPath = 'cv-photos/'.$admin->id.'/portrait.png';
        Storage::disk('local')->put($photoPath, UploadedFile::fake()->image('portrait.png', 180, 220)->get());

        $resume = $this->makeResume($admin, [
            'photo_path' => $photoPath,
            'basics' => array_merge($schema->defaultBasics($admin), [
                'full_name' => 'Zayn LONDJI',
                'headline' => 'Stratège Digital & CMO',
                'kpis' => [
                    ['value' => '13+', 'label' => 'Sites livrés'],
                    ['value' => '25+', 'label' => 'Audits SEO'],
                ],
            ]),
        ]);

        foreach (array_keys($schema->templates()) as $tpl) {
            $resume->update([
                'template' => $tpl,
                'design' => array_merge($schema->defaultDesign($tpl), ['show_photo' => $tpl === 'timeline-ribbon']),
            ]);

            $response = $this->actingAs($admin)
                ->get(route('cv.export.pdf', $resume))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

            $this->assertStringStartsWith('%PDF', $response->getContent(), "Template {$tpl} did not produce a valid PDF");
        }

        // Verify multi-page sidebar + main page_break_before renders cleanly in mPDF
        $multiSections = $resume->sections;
        $multiSections[] = [
            'id' => 'sec-main-p2',
            'type' => 'custom',
            'title' => 'Projets Page 2',
            'enabled' => true,
            'page_break_before' => true,
            'column' => 'main',
            'content' => '',
            'items' => [
                ['id' => 'mp2-1', 'enabled' => true, 'title' => 'Projet Principal', 'subtitle' => 'Impact', 'date' => '2026', 'description' => 'Détail page 2.'],
            ],
        ];
        $multiSections[] = [
            'id' => 'sec-side-p2',
            'type' => 'custom',
            'title' => 'Chiffres Page 2',
            'enabled' => true,
            'page_break_before' => true,
            'column' => 'sidebar',
            'content' => '',
            'items' => [
                ['id' => 'sp2-1', 'enabled' => true, 'title' => '45+ articles', 'subtitle' => 'Top 1 Google', 'date' => '', 'description' => ''],
            ],
        ];
        $resume->update([
            'template' => 'timeline-ribbon',
            'sections' => $schema->normalizeSections($multiSections, 'fr'),
            'design' => array_merge($schema->defaultDesign('timeline-ribbon'), ['show_photo' => false]),
        ]);
        $multiPdfBytes = app(CvPdfExportService::class)->generatePdfBytes($resume);
        $this->assertStringStartsWith('%PDF', $multiPdfBytes);

        // Verify sidebar social placement, subtle tags, bullet gap and bundled fonts
        $resume->update([
            'design' => array_merge($resume->resolvedDesign(), [
                'social_links_placement' => 'sidebar',
                'tags_style' => 'subtle',
                'bullet_gap' => 5,
                'font_pairing' => 'jakarta-jakarta',
            ]),
        ]);
        $sidebarSocialPdf = app(CvPdfExportService::class)->generatePdfBytes($resume);
        $this->assertStringStartsWith('%PDF', $sidebarSocialPdf);
    }

    public function test_zayn_master_resume_seeder_is_idempotent_and_preserves_manual_edits(): void
    {
        $admin = User::where('email', 'contact@zaynlondji.com')->first()
            ?? User::factory()->create(['is_admin' => true, 'email' => 'contact@zaynlondji.com']);

        // Remove any pre-existing master inside the transaction to test fresh seeding
        Resume::withTrashed()->where('user_id', $admin->id)->where('is_master', true)->forceDelete();
        Resume::withTrashed()->where('uuid', \Database\Seeders\ZaynMasterResumeSeeder::MASTER_UUID)->forceDelete();

        $seeded = \Database\Seeders\ZaynMasterResumeSeeder::seedForAdmin(forceUpdate: false);
        $this->assertNotNull($seeded);
        $this->assertTrue((bool) $seeded->is_master);
        $this->assertSame(1, $seeded->coverLetters()->count());
        $this->assertSame(\Database\Seeders\ZaynMasterResumeSeeder::MASTER_UUID, $seeded->uuid);

        $seeded->update(['title' => 'Titre Personnalisé Prod']);

        $reseeded = \Database\Seeders\ZaynMasterResumeSeeder::seedForAdmin(forceUpdate: false);
        $this->assertSame($seeded->id, $reseeded->id);
        $this->assertSame('Titre Personnalisé Prod', $reseeded->fresh()->title);
        $this->assertSame(1, $reseeded->coverLetters()->count());
    }

    public function test_pdf_export_falls_back_gracefully_when_driver_is_print(): void
    {
        config(['cv.pdf_driver' => 'print']);
        $this->assertSame('print', app(CvPdfExportService::class)->activeDriver());

        $admin = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($admin);

        $this->actingAs($admin)
            ->get(route('cv.export.pdf', $resume))
            ->assertRedirect(route('cv.print', ['resume' => $resume, 'auto' => 1]));
    }

    public function test_livewire_editor_updates_persists_and_imports_case_study_for_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($admin, ['title' => 'Initial CV']);
        $caseStudy = CaseStudy::first();

        $test = Livewire::actingAs($admin)
            ->test(CvStudioEditor::class, ['resume' => $resume])
            ->set('title', 'CV CMO Édité')
            ->call('selectTemplate', 'timeline-ribbon')
            ->call('addSection', 'certifications')
            ->call('applyDensity', 'airy')
            ->set('design.divider_style', 'top-rule')
            ->set('design.skills_style', 'grid-2')
            ->set('design.margin_top_mm', 22)
            ->set('design.margin_bottom_mm', 19)
            ->set('design.bullet_gap', 5)
            ->set('design.summary_line_height', 1.72)
            ->set('design.header_gap', 12)
            ->set('design.social_links_placement', 'sidebar')
            ->set('design.tags_style', 'subtle');

        $resume->refresh();
        $this->assertSame('CV CMO Édité', $resume->title);
        $this->assertSame('timeline-ribbon', $resume->template);
        $this->assertSame('airy', $resume->design['density']);
        $this->assertSame(26, $resume->design['section_gap']);
        $this->assertSame(17, $resume->design['item_gap']);
        $this->assertSame(5, $resume->design['bullet_gap']);
        $this->assertEquals(1.72, $resume->design['summary_line_height']);
        $this->assertSame(12, $resume->design['header_gap']);
        $this->assertSame('sidebar', $resume->design['social_links_placement']);
        $this->assertSame('subtle', $resume->design['tags_style']);
        $this->assertSame(22, $resume->design['margin_top_mm']);
        $this->assertSame(19, $resume->design['margin_bottom_mm']);
        $this->assertSame('top-rule', $resume->design['divider_style']);
        $this->assertSame('grid-2', $resume->design['skills_style']);
        $this->assertTrue(collect($resume->sections)->contains(fn ($s) => $s['type'] === 'certifications'));

        $secondSectionId = $resume->sections[1]['id'];
        $test->call('toggleSectionPageBreak', $secondSectionId);
        $resume->refresh();
        $this->assertTrue((bool) $resume->sections[1]['page_break_before']);

        $this->actingAs($admin)
            ->get(route('cv.print', $resume))
            ->assertOk()
            ->assertSee('cv-div-top-rule')
            ->assertSee('cv-skills-grid-2')
            ->assertSee('cv-page-break');

        if ($caseStudy) {
            $test->call('openCaseStudyImporter')
                ->set('selectedCaseStudyIds', [$caseStudy->id])
                ->call('importCaseStudies');

            $resume->refresh();
            $projectsSection = collect($resume->sections)->firstWhere('type', 'projects');
            $this->assertNotNull($projectsSection);
            $this->assertNotEmpty($projectsSection['items']);
        }
    }
}
