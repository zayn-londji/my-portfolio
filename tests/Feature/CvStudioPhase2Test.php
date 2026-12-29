<?php

namespace Tests\Feature;

use App\Livewire\CvStudioEditor;
use App\Models\Resume;
use App\Models\ResumeCoverLetter;
use App\Models\User;
use App\Services\Cv\CvAtsAnalyzerService;
use App\Services\Cv\CvSchemaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CvStudioPhase2Test extends TestCase
{
    use DatabaseTransactions;

    private function makeResume(User $user, array $overrides = []): Resume
    {
        $schema = app(CvSchemaService::class);
        $template = $overrides['template'] ?? 'executive';
        $locale = $overrides['locale'] ?? 'fr';

        return Resume::create(array_merge([
            'user_id' => $user->id,
            'title' => 'CV CMO Test Phase 2',
            'locale' => $locale,
            'template' => $template,
            'is_master' => false,
            'basics' => array_merge($schema->defaultBasics($user), [
                'full_name' => 'Zayn LONDJI',
                'headline' => 'Directeur Marketing Digital (CMO)',
                'email' => 'hello@zaynlondji.com',
                'phone' => '+237 6 93 90 89 87',
                'location' => 'Yaoundé, Cameroun',
                'website' => 'https://zaynlondji.com',
            ]),
            'sections' => $schema->defaultSections($locale),
            'design' => $schema->defaultDesign($template),
        ], $overrides));
    }

    public function test_ats_analyzer_scores_cv_and_matches_job_description(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($admin, [
            'sections' => [
                [
                    'id' => 'sum', 'type' => 'summary', 'title' => 'Résumé exécutif', 'enabled' => true, 'column' => 'main',
                    'content' => 'Directeur marketing digital orienté résultats, j’ai piloté la croissance organique SEO, les campagnes Google Ads et les automatisations n8n pour plusieurs entreprises B2B en Afrique et en Europe.',
                    'items' => [],
                ],
                [
                    'id' => 'exp', 'type' => 'experience', 'title' => 'Expériences', 'enabled' => true, 'column' => 'main', 'content' => '',
                    'items' => [[
                        'id' => 'e1', 'enabled' => true,
                        'role' => 'CMO', 'company' => 'DRILCON GROUP', 'location' => 'Yaoundé',
                        'start_date' => '2024-01', 'end_date' => '', 'current' => true,
                        'summary' => '',
                        'highlights' => "Piloté la refonte SEO générant **+180% de trafic organique**.\nDéployé des campagnes Google Ads réduisant le coût par lead de **35%**.\nAutomatisé le CRM avec **n8n** et **Laravel** pour 25+ clients.",
                        'tags' => 'SEO, Google Ads, Laravel', 'url' => '',
                    ]],
                ],
                [
                    'id' => 'edu', 'type' => 'education', 'title' => 'Formation', 'enabled' => true, 'column' => 'main', 'content' => '',
                    'items' => [['id' => 'd1', 'enabled' => true, 'degree' => 'Licence Pro', 'school' => 'IME', 'location' => 'Bafoussam', 'start_date' => '2024', 'end_date' => '2025', 'current' => false, 'details' => '']],
                ],
                [
                    'id' => 'sk', 'type' => 'skills', 'title' => 'Compétences', 'enabled' => true, 'column' => 'sidebar', 'content' => '',
                    'items' => [['id' => 's1', 'enabled' => true, 'category' => 'Acquisition', 'items' => 'SEO, Google Ads, Meta Ads, GA4, GTM, n8n, Laravel', 'level' => 90]],
                ],
                [
                    'id' => 'lg', 'type' => 'languages', 'title' => 'Langues', 'enabled' => true, 'column' => 'sidebar', 'content' => '',
                    'items' => [['id' => 'l1', 'enabled' => true, 'name' => 'Français', 'level_label' => 'Natif', 'level' => 100]],
                ],
            ],
        ]);

        $job = 'Nous recherchons un Head of Growth maîtrisant le SEO, Google Ads, GA4, Kubernetes et Snowflake pour piloter la croissance B2B.';
        $result = app(CvAtsAnalyzerService::class)->analyze($resume, $job);

        $this->assertGreaterThanOrEqual(70, $result['score']);
        $this->assertCount(6, $result['checks']);
        $this->assertNotNull($result['job_match']);
        $this->assertGreaterThan(0, $result['job_match']['match_percent']);

        $matchedLower = array_map('mb_strtolower', $result['job_match']['matched_keywords']);
        $missingLower = array_map('mb_strtolower', $result['job_match']['missing_keywords']);
        $this->assertContains('google ads', $matchedLower);
        $this->assertContains('kubernetes', $missingLower);
    }

    public function test_docx_export_returns_valid_word_archive_and_blocks_other_members(): void
    {
        $owner = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $other = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $resume = $this->makeResume($owner);

        $response = $this->actingAs($owner)
            ->get(route('cv.export.docx', $resume))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->assertStringStartsWith('PK', $response->getContent());

        $this->actingAs($other)
            ->get(route('cv.export.docx', $resume))
            ->assertForbidden();
    }

    public function test_snapshots_create_restore_with_safety_backup_and_master_library_import(): void
    {
        $member = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $other = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);

        $master = $this->makeResume($member, ['title' => 'Mon CV Maître', 'is_master' => true]);
        $otherMaster = $this->makeResume($other, ['title' => 'CV Maître Autre', 'is_master' => true]);
        $target = $this->makeResume($member, ['title' => 'Variante CMO', 'template' => 'executive']);

        $test = Livewire::actingAs($member)
            ->test(CvStudioEditor::class, ['resume' => $target])
            ->set('snapshotLabel', 'Version initiale')
            ->call('createSnapshot')
            ->call('selectTemplate', 'swiss-grid');

        $target->refresh();
        $this->assertSame('swiss-grid', $target->template);
        $snap = $target->snapshots()->where('label', 'Version initiale')->firstOrFail();

        // Restore creates safety backup + restores original template
        $test->call('restoreSnapshot', $snap->id);
        $target->refresh();
        $this->assertSame('executive', $target->template);
        $this->assertGreaterThanOrEqual(2, $target->snapshots()->count());

        // Import section from own master CV
        $sectionId = $master->resolvedSections()[0]['id'];
        $beforeCount = count($target->resolvedSections());
        $test->call('importSectionFromMaster', $master->id, $sectionId);
        $target->refresh();
        $this->assertCount($beforeCount + 1, $target->resolvedSections());

        // Cannot import from another user's master CV
        $otherSecId = $otherMaster->resolvedSections()[0]['id'];
        $test->call('importSectionFromMaster', $otherMaster->id, $otherSecId)
            ->assertForbidden();
    }

    public function test_cover_letter_crud_and_pdf_and_pack_pdf_export(): void
    {
        $owner = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $other = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $resume = $this->makeResume($owner);

        $test = Livewire::actingAs($owner)
            ->test(CvStudioEditor::class, ['resume' => $resume])
            ->call('createCoverLetter')
            ->set('letterData.recipient_company', 'Mixxit Portugal')
            ->set('letterData.subject', 'Candidature Head of Digital');

        $letter = ResumeCoverLetter::where('resume_id', $resume->id)->firstOrFail();
        $this->assertSame('Mixxit Portugal', $letter->recipient_company);
        $this->assertSame('Candidature Head of Digital', $letter->subject);

        // Standalone Cover Letter PDF
        $letterPdf = $this->actingAs($owner)
            ->get(route('cv.letter.pdf', ['resume' => $resume, 'letter' => $letter]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringStartsWith('%PDF', $letterPdf->getContent());

        // Combined Duo Pack PDF (CV + Cover Letter via FPDI)
        $packPdf = $this->actingAs($owner)
            ->get(route('cv.letter.pack-pdf', ['resume' => $resume, 'letter' => $letter]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringStartsWith('%PDF', $packPdf->getContent());

        // Isolation for other member
        $this->actingAs($other)
            ->get(route('cv.letter.pdf', ['resume' => $resume, 'letter' => $letter]))
            ->assertForbidden();
        $this->actingAs($other)
            ->get(route('cv.letter.pack-pdf', ['resume' => $resume, 'letter' => $letter]))
            ->assertForbidden();
    }

    public function test_private_share_link_respects_toggle_download_expiration_and_password(): void
    {
        $owner = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $token = Str::random(32);
        $resume = $this->makeResume($owner, [
            'share_enabled' => false,
            'share_allow_download' => true,
            'share_token' => $token,
        ]);

        // Disabled by default -> 404
        $this->get(route('cv.share.show', ['token' => $token]))->assertNotFound();

        // Enabled without password -> 200 + view count + PDF download count
        $resume->update(['share_enabled' => true]);
        $this->get(route('cv.share.show', ['token' => $token]))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Zayn LONDJI');

        $resume->refresh();
        $this->assertSame(1, $resume->share_views_count);

        $pdfResp = $this->get(route('cv.share.pdf', ['token' => $token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfResp->getContent());
        $resume->refresh();
        $this->assertSame(1, $resume->share_downloads_count);

        // Disable download -> 403
        $resume->update(['share_allow_download' => false]);
        $this->get(route('cv.share.pdf', ['token' => $token]))->assertForbidden();

        // Expired -> 404
        $resume->update(['share_expires_at' => now()->subMinute()]);
        $this->get(route('cv.share.show', ['token' => $token]))->assertNotFound();

        // Password protection flow
        $resume->update([
            'share_expires_at' => now()->addDay(),
            'share_allow_download' => true,
            'share_password_hash' => Hash::make('secret2026'),
        ]);

        $this->flushSession();
        $this->get(route('cv.share.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Ce CV est protégé');

        $this->post(route('cv.share.unlock', ['token' => $token]), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->post(route('cv.share.unlock', ['token' => $token]), ['password' => 'secret2026'])
            ->assertRedirect(route('cv.share.show', ['token' => $token]));

        $this->get(route('cv.share.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Zayn LONDJI');
    }
}
