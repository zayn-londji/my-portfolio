<?php

namespace Tests\Feature;

use App\Livewire\ProposalBrickSelector;
use App\Livewire\ProposalFeedbackForm;
use App\Livewire\ProposalRoadmap;
use App\Mail\ProposalActivityAlertMail;
use App\Models\CaseStudy;
use App\Models\Inquiry;
use App\Models\Proposal;
use App\Models\ProposalBrick;
use App\Models\ProposalEvent;
use App\Models\ProposalProof;
use App\Models\ProposalResponse;
use App\Models\ProposalTemplate;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\ProposalStudioSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ProposalStudioTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Cache::forget(SiteSetting::CACHE_KEY);
        Cache::forget('zayn_seo_sitemap_xml');
        parent::tearDown();
    }

    public function test_seeder_is_idempotent_and_creates_bricks_and_templates(): void
    {
        $this->seed(ProposalStudioSeeder::class);
        $this->seed(ProposalStudioSeeder::class);

        $this->assertGreaterThanOrEqual(7, ProposalBrick::count());
        $this->assertGreaterThanOrEqual(4, ProposalTemplate::count());

        $this->assertDatabaseHas('proposal_templates', ['slug' => 'btp-construction']);
        $this->assertDatabaseHas('proposal_templates', ['slug' => 'commerce-pagnes-mode']);
        $this->assertDatabaseHas('proposal_templates', ['slug' => 'cabinet-services-conseil']);
        $this->assertDatabaseHas('proposal_templates', ['slug' => 'pme-locale-distribution']);
    }

    public function test_template_hydrates_proposal_payload_with_bricks_and_deduplicated_questions(): void
    {
        $this->seed(ProposalStudioSeeder::class);

        $template = ProposalTemplate::where('slug', 'commerce-pagnes-mode')->firstOrFail();
        $payload = $template->buildFormPayload();

        $this->assertSame('Commerce & Mode', $payload['sector']);
        $this->assertNotEmpty($payload['bricks']);
        $this->assertNotEmpty($payload['questions']);
        $this->assertNotEmpty($payload['roadmap_phases']);
        $this->assertTrue($payload['show_reframing']);
        $this->assertTrue($payload['show_budget']);

        $questionTexts = array_map(fn (array $q) => mb_strtolower($q['question']), $payload['questions']);
        $this->assertSame(count($questionTexts), count(array_unique($questionTexts)));
    }

    public function test_direct_access_proposal_renders_with_noindex_and_zero_unicode_arrows(): void
    {
        $caseStudy = CaseStudy::published()->first();

        $proposal = Proposal::create([
            'client_name' => 'Nadège Kamdem',
            'company_name' => 'Maison Akoua',
            'sector' => 'Commerce & Mode',
            'status' => 'sent',
            'title' => 'Structurer vos ventes en ligne et rentabiliser votre visibilité',
            'hero_subtitle' => 'Catalogue clair et tunnel WhatsApp avant la publicité.',
            'intro_message' => 'Merci pour notre échange sur WhatsApp.',
            'key_highlights' => [
                ['label' => 'Objectif', 'value' => '+ de ventes fluides'],
            ],
            'understood_context' => 'Vous souhaitez vendre vos pagnes sans répéter les prix en commentaire.',
            'understood_goals' => ['Catalogue mobile clair'],
            'show_reframing' => true,
            'reframing_title' => 'Pourquoi structurer avant de booster',
            'reframing_before_title' => 'Boost direct',
            'reframing_before_points' => ['Likes sans ventes'],
            'reframing_after_title' => 'Système structuré',
            'reframing_after_points' => ['Catalogue + WhatsApp'],
            'bricks' => [
                [
                    'title' => 'Site catalogue évolutif',
                    'badge_label' => 'Fondation',
                    'typical_duration' => '2 semaines',
                    'why_it_matters' => 'Votre boutique disponible 24h/24.',
                    'deliverables' => ['Design mobile-first'],
                    'client_impact' => 'Commandes fluides en 2 clics.',
                ],
            ],
            'show_roadmap' => true,
            'roadmap_phases' => [
                ['phase' => 'Phase 1', 'title' => 'Fondations', 'duration' => 'Semaines 1-2', 'description' => 'Mise en ligne du catalogue.'],
            ],
            'show_questions' => true,
            'questions' => [
                ['id' => 'q-fb', 'question' => 'Avez-vous les accès admin Facebook ?', 'type' => 'yes_no_unsure', 'required' => true],
            ],
            'show_budget' => true,
            'currency' => 'XAF',
            'budget_options' => [
                ['name' => 'Option 1 — Essentiel', 'tagline' => 'Bases solides', 'price_xaf' => 350000, 'is_recommended' => true, 'features' => ['Catalogue']],
            ],
        ]);

        if ($caseStudy) {
            $proposal->caseStudies()->attach($caseStudy->id, ['sort_order' => 0]);
        }

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',
        ])->get(route('proposals.show', ['slug' => $proposal->slug]));

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('noindex, nofollow, noarchive', false)
            ->assertSee('Maison Akoua')
            ->assertSee('Site catalogue évolutif')
            ->assertSee('Phase 1')
            ->assertSee('Avez-vous les accès admin Facebook ?')
            ->assertSee('Option 1 — Essentiel');

        if ($caseStudy) {
            $response->assertSee($caseStudy->client_name);
        }

        $html = $response->getContent();
        $this->assertStringNotContainsString('→', $html);
        $this->assertStringNotContainsString('↗', $html);
        $this->assertStringNotContainsString('←', $html);

        $proposal->refresh();
        $this->assertSame(1, $proposal->views_count);
        $this->assertSame(1, $proposal->unique_views_count);
        $this->assertSame('viewed', $proposal->status);
        $this->assertNotNull($proposal->first_opened_at);
    }

    public function test_admin_preview_does_not_increment_views_or_change_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $proposal = Proposal::create([
            'client_name' => 'Client Test',
            'company_name' => 'Entreprise Test',
            'status' => 'sent',
            'title' => 'Proposition aperçu admin',
        ]);

        $this->actingAs($admin)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0'])
            ->get($proposal->previewUrl())
            ->assertOk()
            ->assertSee('Mode aperçu administrateur');

        $proposal->refresh();
        $this->assertSame(0, $proposal->views_count);
        $this->assertSame(0, $proposal->unique_views_count);
        $this->assertSame('sent', $proposal->status);
        $this->assertSame(0, ProposalEvent::where('proposal_id', $proposal->id)->count());
    }

    public function test_optional_access_code_protects_proposal_and_uses_neutral_meta(): void
    {
        $proposal = Proposal::create([
            'client_name' => 'Confidentiel',
            'company_name' => 'SecretCorp',
            'status' => 'sent',
            'title' => 'Plan confidentiel interne',
            'access_code_hash' => Hash::make('2379'),
        ]);

        $locked = $this->get(route('proposals.show', ['slug' => $proposal->slug]));
        $locked->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Accès protégé')
            ->assertDontSee('SecretCorp')
            ->assertDontSee('Plan confidentiel interne');

        $this->post(route('proposals.unlock', ['slug' => $proposal->slug]), [
            'access_code' => '0000',
        ])->assertSessionHasErrors('access_code');

        $this->post(route('proposals.unlock', ['slug' => $proposal->slug]), [
            'access_code' => '2379',
        ])->assertRedirect(route('proposals.show', ['slug' => $proposal->slug]));

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Safari/605.1.15'])
            ->get(route('proposals.show', ['slug' => $proposal->slug]))
            ->assertOk()
            ->assertSee('SecretCorp')
            ->assertSee('Plan confidentiel interne');
    }

    public function test_expired_and_inactive_proposals_return_410_noindex(): void
    {
        $expired = Proposal::create([
            'client_name' => 'Expired Client',
            'status' => 'sent',
            'title' => 'Proposition expirée',
            'expires_at' => now()->subDay(),
        ]);

        $this->get(route('proposals.show', ['slug' => $expired->slug]))
            ->assertStatus(410)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Cette proposition n’est plus active');

        $inactive = Proposal::create([
            'client_name' => 'Disabled Client',
            'status' => 'sent',
            'title' => 'Proposition désactivée',
            'is_active' => false,
        ]);

        $this->get(route('proposals.show', ['slug' => $inactive->slug]))
            ->assertStatus(410)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_whatsapp_redirect_uses_global_setting_and_tracks_click(): void
    {
        SiteSetting::setMany(['whatsapp_number' => '+237 690 00 11 22'], 'general');

        $proposal = Proposal::create([
            'client_name' => 'Marc',
            'company_name' => 'BTP Horizon',
            'status' => 'viewed',
            'title' => 'Développer vos chantiers',
        ]);

        $response = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Android Mobile Chrome/120.0'])
            ->get(route('proposals.whatsapp', [
                'slug' => $proposal->slug,
                'option' => 'Option 2 — Croissance',
                'note' => 'cadrage_complete',
            ]));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/237690001122?text=', $location);
        $this->assertStringContainsString(rawurlencode('Option 2 — Croissance'), $location);

        $proposal->refresh();
        $this->assertSame(1, $proposal->whatsapp_clicks_count);
    }

    public function test_livewire_feedback_form_saves_response_and_updates_status(): void
    {
        $proposal = Proposal::create([
            'client_name' => 'Claire',
            'company_name' => 'Atelier Claire',
            'status' => 'viewed',
            'title' => 'Boutique catalogue en ligne',
            'show_questions' => true,
            'questions' => [
                ['id' => 'q-access', 'question' => 'Avez-vous les accès admin ?', 'type' => 'yes_no_unsure', 'required' => true],
                ['id' => 'q-origin', 'question' => 'Qui a créé la page ?', 'type' => 'text', 'required' => false],
            ],
            'show_budget' => true,
            'budget_options' => [
                ['name' => 'Option 1', 'price_xaf' => 250000, 'is_recommended' => false],
                ['name' => 'Option 2', 'price_xaf' => 550000, 'is_recommended' => true],
            ],
        ]);

        Livewire::test(ProposalFeedbackForm::class, ['proposal' => $proposal])
            ->set('answers.q-access.status', 'a_verifier')
            ->set('answers.q-access.note', 'Créée par mon cousin')
            ->set('answers.q-origin.text', 'Ancien prestataire en 2023')
            ->set('freeComment', 'On peut démarrer début du mois prochain.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true)
            ->assertSee('Merci, vos réponses sont bien enregistrées !');

        $this->assertDatabaseHas('proposal_responses', [
            'proposal_id' => $proposal->id,
            'selected_budget_option' => 'Option 2',
            'free_comment' => 'On peut démarrer début du mois prochain.',
        ]);

        $responseRow = ProposalResponse::where('proposal_id', $proposal->id)->firstOrFail();
        $this->assertSame('a_verifier', $responseRow->answers['q-access']['status']);
        $this->assertSame('Ancien prestataire en 2023', $responseRow->answers['q-origin']['text']);

        $proposal->refresh();
        $this->assertSame('responded', $proposal->status);
    }

    public function test_robots_and_sitemap_exclude_proposals(): void
    {
        $proposal = Proposal::create([
            'client_name' => 'Hidden Client',
            'status' => 'sent',
            'title' => 'Invisible sur Google',
        ]);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /proposition');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('/proposition/')
            ->assertDontSee($proposal->slug);
    }

    public function test_clone_for_new_client_resets_stats_and_access_code(): void
    {
        $proposal = Proposal::create([
            'client_name' => 'Original',
            'company_name' => 'OrigCo',
            'status' => 'responded',
            'title' => 'Offre initiale',
            'access_code_hash' => Hash::make('secret'),
            'views_count' => 12,
            'unique_views_count' => 5,
            'whatsapp_clicks_count' => 2,
            'first_opened_at' => now()->subDays(2),
            'last_opened_at' => now(),
            'sent_at' => now()->subDays(3),
        ]);

        $clone = $proposal->cloneForNewClient();

        $this->assertNotSame($proposal->id, $clone->id);
        $this->assertNotSame($proposal->slug, $clone->slug);
        $this->assertSame('draft', $clone->status);
        $this->assertNull($clone->access_code_hash);
        $this->assertSame(0, $clone->views_count);
        $this->assertSame(0, $clone->unique_views_count);
        $this->assertSame(0, $clone->whatsapp_clicks_count);
        $this->assertNull($clone->sent_at);
    }

    public function test_admin_filament_proposal_pages_render_for_admin(): void
    {
        $this->seed(ProposalStudioSeeder::class);
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $adminBase = '/'.config('app.admin_path');

        $this->actingAs($admin)->get($adminBase.'/proposals')->assertOk();
        $this->actingAs($admin)->get($adminBase.'/proposals/create')->assertOk();
        $this->actingAs($admin)->get($adminBase.'/proposal-templates')->assertOk();
        $this->actingAs($admin)->get($adminBase.'/proposal-bricks')->assertOk();
    }

    public function test_first_open_sends_single_email_alert_and_respects_toggle(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['is_admin' => true, 'role' => 'admin', 'email' => 'owner@example.test']);

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'client_name' => 'Aline',
            'company_name' => 'Studio Aline',
            'status' => 'sent',
            'title' => 'Refonte digitale',
            'notify_on_open' => true,
        ]);

        // Admin preview must never trigger email
        $this->actingAs($owner)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0'])
            ->get($proposal->previewUrl())
            ->assertOk();
        Mail::assertNothingSent();

        // Logout so next request acts as external client
        auth()->logout();

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 iPhone Safari/604.1'])
            ->get($proposal->publicUrl())
            ->assertOk();

        Mail::assertSent(ProposalActivityAlertMail::class, 1);
        Mail::assertSent(ProposalActivityAlertMail::class, fn (ProposalActivityAlertMail $mail): bool => $mail->hasTo('owner@example.test') && $mail->alertType === 'first_open');

        // Second visitor must not trigger a duplicate alert
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Android Chrome/121.0'])
            ->get($proposal->publicUrl())
            ->assertOk();

        Mail::assertSent(ProposalActivityAlertMail::class, 1);

        // Toggle off suppresses alert
        $silentProposal = Proposal::create([
            'user_id' => $owner->id,
            'client_name' => 'Silent',
            'status' => 'sent',
            'title' => 'Sans alerte',
            'notify_on_open' => false,
        ]);

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Android Chrome/122.0'])
            ->get($silentProposal->publicUrl())
            ->assertOk();

        Mail::assertSent(ProposalActivityAlertMail::class, 1);
    }

    public function test_cadrage_submission_sends_email_alert_when_enabled(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['is_admin' => true, 'role' => 'admin', 'email' => 'owner2@example.test']);

        $proposal = Proposal::create([
            'user_id' => $owner->id,
            'client_name' => 'Paul',
            'company_name' => 'BTP Paul',
            'status' => 'viewed',
            'title' => 'Acquisition chantiers',
            'notify_on_response' => true,
            'show_questions' => true,
            'questions' => [
                ['id' => 'q-1', 'question' => 'Avez-vous des photos de chantiers ?', 'type' => 'yes_no_unsure', 'required' => true],
            ],
        ]);

        Livewire::test(ProposalFeedbackForm::class, ['proposal' => $proposal])
            ->set('answers.q-1.status', 'oui')
            ->set('freeComment', 'Disponible dès lundi.')
            ->call('submit')
            ->assertHasNoErrors();

        Mail::assertSent(ProposalActivityAlertMail::class, function (ProposalActivityAlertMail $mail) use ($proposal): bool {
            return $mail->hasTo('owner2@example.test')
                && $mail->alertType === 'response_submitted'
                && $mail->proposal->id === $proposal->id
                && $mail->response !== null;
        });
    }

    public function test_pdf_export_generates_valid_pdf_tracks_download_and_respects_permissions(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $caseStudy = CaseStudy::published()->first();

        $proposal = Proposal::create([
            'client_name' => 'Sophie',
            'company_name' => 'Maison Sophie',
            'sector' => 'Commerce & Mode',
            'status' => 'sent',
            'title' => 'Stratégie digitale & boutique catalogue',
            'hero_subtitle' => 'Des fondations claires avant la publicité.',
            'intro_message' => 'Merci pour notre échange sur WhatsApp.',
            'key_highlights' => [['label' => 'Objectif', 'value' => 'Ventes fluides']],
            'understood_context' => 'Vous souhaitez vendre vos articles plus efficacement.',
            'understood_goals' => ['Catalogue mobile'],
            'show_reframing' => true,
            'reframing_title' => 'Pourquoi structurer avant de booster',
            'reframing_before_title' => 'Boost direct',
            'reframing_before_points' => ['Curieux non qualifiés'],
            'reframing_after_title' => 'Système durable',
            'reframing_after_points' => ['Catalogue + WhatsApp'],
            'bricks' => [
                [
                    'title' => 'Site catalogue',
                    'badge_label' => 'Fondation',
                    'typical_duration' => '2 semaines',
                    'why_it_matters' => 'Votre boutique 24h/24.',
                    'deliverables' => ['Design mobile-first'],
                    'client_impact' => 'Commandes en 2 clics.',
                ],
            ],
            'show_roadmap' => true,
            'roadmap_phases' => [['phase' => 'Phase 1', 'title' => 'Fondations', 'duration' => 'S1-S2', 'description' => 'Mise en ligne']],
            'show_questions' => true,
            'questions' => [['id' => 'q-fb', 'question' => 'Accès admin Facebook ?', 'type' => 'yes_no_unsure', 'required' => false]],
            'show_budget' => true,
            'currency' => 'XAF',
            'budget_options' => [['name' => 'Option 1', 'price_xaf' => 350000, 'is_recommended' => true, 'features' => ['Catalogue']]],
            'allow_pdf_download' => true,
        ]);

        if ($caseStudy) {
            $proposal->caseStudies()->attach($caseStudy->id, ['sort_order' => 0]);
        }

        // Client PDF download works & increments counter
        $pdfResponse = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 iPhone Safari/604.1'])
            ->get($proposal->pdfUrl());

        $pdfResponse->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());
        $this->assertLessThan(1500000, strlen($pdfResponse->getContent()), 'Generated PDF should stay lightweight (<1.5MB) for WhatsApp/3G.');

        $proposal->refresh();
        $this->assertSame(1, $proposal->pdf_downloads_count);

        // Disabled client PDF returns 403, but admin preview still works without incrementing
        $proposal->update(['allow_pdf_download' => false]);
        $this->get($proposal->pdfUrl())->assertForbidden();

        $this->actingAs($admin)
            ->get($proposal->adminPdfUrl())
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $proposal->refresh();
        $this->assertSame(1, $proposal->pdf_downloads_count);

        // Locked proposal redirects unauthenticated PDF request to show page
        auth()->logout();
        $proposal->update([
            'allow_pdf_download' => true,
            'access_code_hash' => Hash::make('9988'),
        ]);
        $this->get($proposal->pdfUrl())->assertRedirect($proposal->publicUrl());
    }

    public function test_admin_dashboard_renders_active_proposals_widget(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Proposal::create([
            'client_name' => 'Widget Client',
            'company_name' => 'WidgetCorp',
            'status' => 'viewed',
            'title' => 'Test widget dashboard',
            'last_opened_at' => now()->subDays(2),
        ]);

        $this->actingAs($admin)
            ->get('/'.config('app.admin_path'))
            ->assertOk()
            ->assertSee('ActiveProposalsWidget');

        Livewire::actingAs($admin)
            ->test(\App\Filament\Widgets\ActiveProposalsWidget::class)
            ->assertSee('Propositions stratégiques')
            ->assertSee('WidgetCorp')
            ->assertSee('Ouverte — à relancer');
    }

    public function test_intro_media_resolves_youtube_vimeo_loom_mp4_audio_and_rejects_unsafe_urls(): void
    {
        $proposal = Proposal::create([
            'client_name' => 'Media Client',
            'status' => 'sent',
            'title' => 'Proposition avec capsule',
            'intro_media_label' => 'Mot vidéo 45s',
            'intro_media_url' => 'https://www.youtube.com/watch?v=BFEIH45izhs',
        ]);

        $this->assertSame([
            'type' => 'youtube',
            'url' => 'https://www.youtube.com/embed/BFEIH45izhs?rel=0',
            'label' => 'Mot vidéo 45s',
            'thumbnail' => 'https://i.ytimg.com/vi/BFEIH45izhs/hqdefault.jpg',
            'is_vertical' => false,
        ], $proposal->introMedia());

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 iPhone Safari/604.1'])
            ->get($proposal->publicUrl())
            ->assertOk()
            ->assertSee('<meta name="referrer" content="strict-origin-when-cross-origin">', false)
            ->assertSee('referrerpolicy="strict-origin-when-cross-origin"', false)
            ->assertSee('https://i.ytimg.com/vi/BFEIH45izhs/hqdefault.jpg', false)
            ->assertSee('Mot vidéo 45s')
            ->assertSee('https://www.youtube.com/embed/BFEIH45izhs?rel=0', false);

        $proposal->intro_media_url = 'https://vimeo.com/123456789';
        $this->assertSame('vimeo', $proposal->introMedia()['type']);

        $proposal->intro_media_url = 'https://www.loom.com/share/abc123def456';
        $this->assertSame([
            'type' => 'loom',
            'url' => 'https://www.loom.com/embed/abc123def456',
            'label' => 'Mot vidéo 45s',
        ], $proposal->introMedia());

        $proposal->intro_media_url = 'https://cdn.example.com/intro.mp4';
        $this->assertSame('mp4', $proposal->introMedia()['type']);

        $proposal->intro_media_url = 'https://cdn.example.com/note-vocale.mp3';
        $this->assertSame('audio', $proposal->introMedia()['type']);

        $proposal->intro_media_url = 'javascript:alert(1)';
        $this->assertNull($proposal->introMedia());
    }

    public function test_optional_brick_selector_toggles_bricks_and_syncs_with_feedback_and_whatsapp(): void
    {
        SiteSetting::setMany(['whatsapp_number' => '+237 699 11 22 33'], 'general');

        $proposal = Proposal::create([
            'client_name' => 'Inès',
            'company_name' => 'Boutique Inès',
            'status' => 'viewed',
            'title' => 'Catalogue modulaire',
            'allow_brick_selection' => true,
            'currency' => 'XAF',
            'bricks' => [
                [
                    'title' => 'Site catalogue',
                    'badge_label' => 'Fondation',
                    'why_it_matters' => 'Votre base durable.',
                    'is_optional' => false,
                    'selected_by_default' => true,
                    'price_xaf' => 300000,
                ],
                [
                    'title' => 'Campagnes Meta Ads',
                    'badge_label' => 'Acquisition',
                    'why_it_matters' => 'Accélérer vos ventes.',
                    'is_optional' => true,
                    'selected_by_default' => false,
                    'price_xaf' => 200000,
                ],
            ],
            'show_questions' => true,
            'questions' => [
                ['id' => 'q-1', 'question' => 'Accès admin Facebook ?', 'type' => 'yes_no_unsure', 'required' => true],
            ],
        ]);

        // Core brick stays locked; optional brick toggles and dispatches event
        Livewire::test(ProposalBrickSelector::class, ['proposal' => $proposal])
            ->assertSee('Socle inclus')
            ->assertSee('300 000 FCFA')
            ->call('toggleBrick', 0)
            ->assertSet('selectedIndexes', [0])
            ->call('toggleBrick', 1)
            ->assertSet('selectedIndexes', [0, 1])
            ->assertSee('500 000 FCFA')
            ->assertDispatched('proposal-bricks-updated', bricks: ['Site catalogue', 'Campagnes Meta Ads']);

        // Feedback form stores selected bricks and broadcasts updated WhatsApp URL
        Livewire::test(ProposalFeedbackForm::class, ['proposal' => $proposal])
            ->dispatch('proposal-bricks-updated', bricks: ['Site catalogue', 'Campagnes Meta Ads'])
            ->assertDispatched('proposal-whatsapp-url-updated')
            ->set('answers.q-1.status', 'oui')
            ->call('submit')
            ->assertHasNoErrors();

        $saved = ProposalResponse::where('proposal_id', $proposal->id)->firstOrFail();
        $this->assertSame(['Site catalogue', 'Campagnes Meta Ads'], $saved->selected_bricks);

        // WhatsApp redirect carries selected bricks into message
        $redirect = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Android Mobile Chrome/120.0'])
            ->get(route('proposals.whatsapp', [
                'slug' => $proposal->slug,
                'bricks' => 'Site catalogue | Campagnes Meta Ads',
            ]));

        $redirect->assertRedirect();
        $this->assertStringContainsString(rawurlencode('Site catalogue, Campagnes Meta Ads'), (string) $redirect->headers->get('Location'));
    }

    public function test_convert_proposal_to_inquiry_is_idempotent_and_marks_proposal_accepted(): void
    {
        $proposal = Proposal::create([
            'client_name' => 'Jean-Luc',
            'company_name' => 'JL Construction',
            'client_whatsapp' => '+237 677 00 11 22',
            'client_email' => 'jl@construction.cm',
            'sector' => 'BTP & Construction',
            'status' => 'responded',
            'title' => 'Système acquisition BTP',
            'bricks' => [
                ['title' => 'Site vitrine'],
                ['title' => 'Google Business Profile'],
            ],
        ]);

        ProposalResponse::create([
            'proposal_id' => $proposal->id,
            'respondent_name' => 'Jean-Luc',
            'selected_budget_option' => 'Option 2 — Croissance',
            'selected_bricks' => ['Site vitrine', 'Google Business Profile'],
            'answers' => [
                'q-photos' => ['question' => 'Photos chantiers ?', 'status' => 'oui'],
            ],
            'free_comment' => 'Prêt à démarrer ce mois-ci.',
        ]);

        $inquiry = $proposal->convertToInquiry();
        $proposal->refresh();

        $this->assertInstanceOf(Inquiry::class, $inquiry);
        $this->assertSame('jl@construction.cm', $inquiry->email);
        $this->assertSame('JL Construction', $inquiry->organization);
        $this->assertSame('qualified', $inquiry->status);
        $this->assertStringContainsString('Site vitrine, Google Business Profile', $inquiry->message);
        $this->assertStringContainsString('Option 2 — Croissance', $inquiry->message);
        $this->assertStringContainsString('Prêt à démarrer ce mois-ci.', $inquiry->message);
        $this->assertSame($inquiry->id, $proposal->converted_inquiry_id);
        $this->assertSame('accepted', $proposal->status);
        $this->assertNotNull($proposal->converted_at);

        // Calling convertToInquiry() again must be idempotent
        $second = $proposal->convertToInquiry();
        $this->assertSame($inquiry->id, $second->id);
        $this->assertSame(1, Inquiry::where('email', 'jl@construction.cm')->count());
    }

    public function test_roadmap_dynamically_adds_and_removes_conditional_phases_when_optional_bricks_toggle(): void
    {
        $proposal = Proposal::create([
            'client_name' => 'Amina Test',
            'status' => 'viewed',
            'title' => 'Planning dynamique',
            'allow_brick_selection' => true,
            'show_roadmap' => true,
            'bricks' => [
                [
                    'title' => 'Audit Facebook',
                    'why_it_matters' => 'Base.',
                    'is_optional' => false,
                    'selected_by_default' => true,
                    'price_xaf' => 0,
                ],
                [
                    'title' => 'Mini-site catalogue',
                    'why_it_matters' => 'Option boutique.',
                    'is_optional' => true,
                    'selected_by_default' => false,
                    'price_xaf' => 230000,
                ],
            ],
            'roadmap_phases' => [
                [
                    'phase' => 'Semaine 1',
                    'title' => 'Fondations Facebook',
                    'duration' => 'S1',
                    'description' => 'Audit & refonte.',
                ],
                [
                    'phase' => 'Semaines 2 à 3',
                    'title' => 'Création du mini-site catalogue',
                    'duration' => 'S2-S3',
                    'description' => 'Mise en ligne boutique web.',
                    'linked_brick' => 'Mini-site catalogue',
                ],
            ],
        ]);

        // Options-only pricing label check in selector
        Livewire::test(ProposalBrickSelector::class, ['proposal' => $proposal])
            ->call('toggleBrick', 1)
            ->assertSee('+ 230 000 FCFA')
            ->assertSee('d’option(s) ajoutée(s)');

        // Roadmap hides conditional phase initially, shows it when brick is selected, hides again on deselect
        Livewire::test(ProposalRoadmap::class, ['proposal' => $proposal])
            ->assertSee('Fondations Facebook')
            ->assertDontSee('Création du mini-site catalogue')
            ->dispatch('proposal-bricks-updated', bricks: ['Audit Facebook', 'Mini-site catalogue'])
            ->assertSee('Création du mini-site catalogue')
            ->assertSee('Ajoutée par votre option')
            ->dispatch('proposal-bricks-updated', bricks: ['Audit Facebook'])
            ->assertDontSee('Création du mini-site catalogue');
    }

    public function test_reusable_proof_library_and_custom_proof_video_serp_flyer_render_correctly(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $serpProof = ProposalProof::create([
            'title' => 'Position #1 Google Formation SST',
            'category' => 'seo_serp',
            'result_label' => '#1 Google',
            'context' => 'Capture SERP locale vérifiée.',
            'image' => '/images/case-studies/ogti-fire-training.webp',
        ]);

        $flyerProof = ProposalProof::create([
            'title' => 'Flyer campagne lancement',
            'category' => 'flyer_visual',
            'result_label' => 'Direction artistique',
            'context' => 'Visuel promotionnel prêt à diffuser.',
        ]);

        $videoProof = ProposalProof::create([
            'title' => 'Vidéo IA produit 30s',
            'category' => 'ai_video',
            'result_label' => 'Format Reels',
            'video_url' => 'https://www.youtube.com/shorts/abc123XYZ00',
            'media_aspect' => '9:16',
            'external_url' => 'https://www.youtube.com/shorts/abc123XYZ00',
        ]);

        $proposal = Proposal::create([
            'client_name' => 'Proof Client',
            'status' => 'sent',
            'title' => 'Preuves multi-formats',
            'custom_proofs' => [
                $serpProof->toProposalProofArray(),
                $flyerProof->toProposalProofArray(),
                $videoProof->toProposalProofArray(),
                [
                    'category' => 'ai_video',
                    'title' => 'Unsafe video ignored',
                    'video_url' => 'javascript:alert(1)',
                ],
            ],
        ]);

        $this->assertNull($proposal->resolveProofMedia(['video_url' => 'javascript:alert(1)']));

        $response = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 iPhone Safari/604.1'])
            ->get($proposal->publicUrl());

        $response->assertOk()
            ->assertSee('Capture SEO / SERP')
            ->assertSee('#1 Google')
            ->assertSee('Flyer &amp; Visuel', false)
            ->assertSee('Vidéo IA / Motion')
            ->assertSee('aspect-[9/16]')
            ->assertSee('https://www.youtube.com/embed/abc123XYZ00?rel=0', false)
            ->assertSee('referrerpolicy="strict-origin-when-cross-origin"', false)
            ->assertSee('Agrandir');

        $html = $response->getContent();
        $this->assertStringNotContainsString('→', $html);
        $this->assertStringNotContainsString('↗', $html);
        $this->assertStringNotContainsString('←', $html);
        $this->assertStringNotContainsString('javascript:alert(1)', $html);

        $pdf = $this->actingAs($admin)->get($proposal->adminPdfUrl());
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $adminBase = '/'.config('app.admin_path');

        $this->actingAs($admin)->get($adminBase.'/proposal-proofs')->assertOk();
        $this->actingAs($admin)->get($adminBase.'/proposal-proofs/create')->assertOk();
    }
}
