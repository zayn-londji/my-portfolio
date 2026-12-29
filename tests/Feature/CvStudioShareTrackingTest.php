<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use App\Livewire\CvStudioEditor;
use App\Models\Resume;
use App\Models\ResumeCoverLetter;
use App\Models\ResumeShareEvent;
use App\Models\ResumeShareLink;
use App\Models\User;
use App\Services\Cv\CvSchemaService;
use App\Services\Cv\CvShareTrackingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CvStudioShareTrackingTest extends TestCase
{
    use DatabaseTransactions;

    private function makeResume(User $user): Resume
    {
        $schema = app(CvSchemaService::class);

        return Resume::create([
            'user_id' => $user->id,
            'title' => 'CV Recruteur Tracking Test',
            'locale' => 'fr',
            'template' => 'timeline-ribbon',
            'is_master' => false,
            'basics' => array_merge($schema->defaultBasics($user), [
                'full_name' => 'Zayn LONDJI',
                'headline' => 'Stratège Digital & IA Appliquée',
                'email' => 'hello@zaynlondji.com',
            ]),
            'sections' => $schema->defaultSections('fr'),
            'design' => $schema->defaultDesign('timeline-ribbon'),
        ]);
    }

    public function test_studio_editor_creates_toggles_and_deletes_named_expiring_share_links(): void
    {
        $owner = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $other = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $resume = $this->makeResume($owner);

        $test = Livewire::actingAs($owner)
            ->test(CvStudioEditor::class, ['resume' => $resume])
            ->set('proSubTab', 'share')
            ->set('newLinkLabel', 'Mixxit — Head of Growth')
            ->set('newLinkRecipientName', 'Sofia')
            ->set('newLinkRecipientCompany', 'Mixxit')
            ->set('newLinkExpiryPreset', '7')
            ->set('newLinkWelcomeNote', 'Merci pour votre intérêt.')
            ->set('newLinkAllowDownload', true)
            ->set('newLinkIncludeCoverLetter', true)
            ->set('newLinkShowPortfolioBridge', true)
            ->call('createShareLink');

        $link = ResumeShareLink::where('resume_id', $resume->id)->firstOrFail();
        $this->assertSame('Mixxit — Head of Growth', $link->label);
        $this->assertSame('Sofia', $link->recipient_name);
        $this->assertSame('Mixxit', $link->recipient_company);
        $this->assertTrue($link->is_active);
        $this->assertNotNull($link->expires_at);
        $this->assertTrue($link->expires_at->isFuture());

        $test->call('toggleShareLinkActive', $link->id);
        $this->assertFalse($link->fresh()->is_active);

        $test->call('toggleShareLinkActive', $link->id);
        $this->assertTrue($link->fresh()->is_active);

        $test->call('deleteShareLink', $link->id);
        $this->assertDatabaseMissing('resume_share_links', ['id' => $link->id]);

        Livewire::actingAs($other)
            ->test(CvStudioEditor::class, ['resume' => $resume])
            ->assertForbidden();
    }

    public function test_full_recruiter_journey_tracks_open_downloads_cta_site_visits_and_contact(): void
    {
        $owner = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($owner);
        ResumeCoverLetter::create(array_merge(
            ResumeCoverLetter::defaultForResume($resume),
            ['resume_id' => $resume->id, 'user_id' => $owner->id]
        ));

        $link = $resume->shareLinks()->create([
            'user_id' => $owner->id,
            'label' => 'Agence Horizon — CMO',
            'recipient_name' => 'Marc',
            'recipient_company' => 'Horizon',
            'welcome_note' => 'Ravi de partager mon parcours.',
            'allow_download' => true,
            'include_cover_letter' => true,
            'show_portfolio_bridge' => true,
            'is_active' => true,
            'expires_at' => now()->addDays(14),
        ]);

        // Regular visitor without cookie produces ZERO events
        $this->get('/services')->assertOk();
        $this->assertSame(0, ResumeShareEvent::where('share_link_id', $link->id)->count());

        // 1. Recruiter opens share link -> 200, noindex, site menu, PDF viewer, cookie set, welcome note & bridge visible
        $openResp = $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/126.0'])
            ->get(route('cv.share.show', ['token' => $link->token]))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Études de cas')
            ->assertSee('Services')
            ->assertSee('apercu.pdf')
            ->assertSee('Bonjour Marc (Horizon)')
            ->assertSee('Ravi de partager mon parcours.')
            ->assertSee('Découvrir mes réalisations sur zaynlondji.com')
            ->assertCookie(CvShareTrackingService::COOKIE_NAME, $link->token);

        // 1b. Inline PDF preview renders valid PDF without incrementing downloads_count
        $previewResp = $this->get(route('cv.share.preview-pdf', ['token' => $link->token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringContainsString('inline;', (string) $previewResp->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $previewResp->getContent());

        $link->refresh();
        $this->assertSame(1, $link->views_count);
        $this->assertSame(0, $link->downloads_count);
        $this->assertNotNull($link->first_opened_at);
        $this->assertDatabaseHas('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'cv_opened',
        ]);

        // 2. Recruiter downloads PDF & Pack PDF
        $pdfResp = $this->get(route('cv.share.pdf', ['token' => $link->token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringStartsWith('%PDF', $pdfResp->getContent());

        $packResp = $this->get(route('cv.share.pack-pdf', ['token' => $link->token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringStartsWith('%PDF', $packResp->getContent());

        $letterResp = $this->get(route('cv.share.letter-pdf', ['token' => $link->token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringStartsWith('%PDF', $letterResp->getContent());

        $link->refresh();
        $this->assertSame(3, $link->downloads_count);
        $this->assertDatabaseHas('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'pdf_downloaded',
        ]);
        $this->assertDatabaseHas('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'pack_downloaded',
        ]);

        // 3. Recruiter clicks portfolio bridge CTA (and open redirect target is safely clamped)
        $this->get(route('cv.share.go', ['token' => $link->token, 'target' => 'services']))
            ->assertRedirect(route('services'));

        $this->get(route('cv.share.go', ['token' => $link->token, 'target' => 'https://evil.example']))
            ->assertRedirect(route('home'));

        $this->assertDatabaseHas('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'cta_clicked',
            'path' => '/services',
        ]);

        // 4. Subsequent visits on zaynlondji.com with the zl_cv_ref cookie are tracked
        $this->withCookie(CvShareTrackingService::COOKIE_NAME, $link->token)
            ->get('/etudes-de-cas')
            ->assertOk();

        $this->withCookie(CvShareTrackingService::COOKIE_NAME, $link->token)
            ->get('/contact')
            ->assertOk();

        $link->refresh();
        $this->assertSame(2, $link->site_visits_count);
        $this->assertDatabaseHas('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'page_visited',
            'path' => '/etudes-de-cas',
        ]);
        $this->assertDatabaseHas('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'page_visited',
            'path' => '/contact',
        ]);

        // 5. Submitting ContactForm with recruiter cookie records contact_submitted
        Livewire::withCookies([CvShareTrackingService::COOKIE_NAME => $link->token])
            ->test(ContactForm::class)
            ->set('name', 'Marc Dupont')
            ->set('email', 'marc@horizon.test')
            ->set('organization', 'Horizon')
            ->set('service_pillar', 'Accompagnement complet')
            ->set('message', 'Bonjour Zayn, nous avons adoré votre CV et vos études de cas !')
            ->call('submit')
            ->assertSet('submitted', true);

        $this->assertDatabaseHas('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'contact_submitted',
        ]);
    }

    public function test_expired_revoked_and_password_protected_share_links(): void
    {
        $owner = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($owner);

        // Expired -> 410 Gone
        $expired = $resume->shareLinks()->create([
            'user_id' => $owner->id,
            'label' => 'Lien expiré',
            'is_active' => true,
            'expires_at' => now()->subMinute(),
        ]);
        $this->get(route('cv.share.show', ['token' => $expired->token]))
            ->assertStatus(410)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Ce lien de partage n’est plus actif');

        $this->get(route('cv.share.preview-pdf', ['token' => $expired->token]))
            ->assertStatus(410)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // Revoked -> 410 Gone
        $revoked = $resume->shareLinks()->create([
            'user_id' => $owner->id,
            'label' => 'Lien révoqué',
            'is_active' => false,
        ]);
        $this->get(route('cv.share.show', ['token' => $revoked->token]))
            ->assertStatus(410)
            ->assertSee('révoqué');

        // Password protected -> unlock required
        $protected = $resume->shareLinks()->create([
            'user_id' => $owner->id,
            'label' => 'Lien protégé',
            'is_active' => true,
            'allow_download' => true,
            'password_hash' => Hash::make('recruiter2026'),
        ]);

        $this->get(route('cv.share.show', ['token' => $protected->token]))
            ->assertOk()
            ->assertSee('Ce CV est protégé');

        $this->get(route('cv.share.pdf', ['token' => $protected->token]))
            ->assertForbidden()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->get(route('cv.share.preview-pdf', ['token' => $protected->token]))
            ->assertForbidden()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->get(route('cv.share.photo', ['token' => $protected->token]))
            ->assertForbidden()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->get('/cv/partage/token-inconnu')
            ->assertNotFound()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->post(route('cv.share.unlock', ['token' => $protected->token]), ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->post(route('cv.share.unlock', ['token' => $protected->token]), ['password' => 'recruiter2026'])
            ->assertRedirect(route('cv.share.show', ['token' => $protected->token]));

        $this->get(route('cv.share.show', ['token' => $protected->token]))
            ->assertOk()
            ->assertSee('Zayn LONDJI');
    }

    public function test_authenticated_member_browsing_is_not_added_to_recruiter_journey(): void
    {
        $owner = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($owner);
        $link = $resume->shareLinks()->create([
            'user_id' => $owner->id,
            'label' => 'Lien de suivi privé',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withCookie(CvShareTrackingService::COOKIE_NAME, $link->token)
            ->get('/services')
            ->assertOk();

        $this->assertDatabaseMissing('resume_share_events', [
            'share_link_id' => $link->id,
            'event_type' => 'page_visited',
        ]);
    }

    public function test_custom_share_link_expiry_must_be_a_future_datetime(): void
    {
        $owner = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($owner);

        Livewire::actingAs($owner)
            ->test(CvStudioEditor::class, ['resume' => $resume])
            ->set('proSubTab', 'share')
            ->set('newLinkLabel', 'Lien expiration personnalisée')
            ->set('newLinkExpiryPreset', 'custom')
            ->set('newLinkCustomExpiry', now()->subDay()->format('Y-m-d\\TH:i'))
            ->call('createShareLink')
            ->assertHasErrors(['newLinkCustomExpiry']);

        $this->assertDatabaseMissing('resume_share_links', [
            'resume_id' => $resume->id,
            'label' => 'Lien expiration personnalisée',
        ]);
    }

    public function test_pdf_export_throttle_response_keeps_the_noindex_header(): void
    {
        $owner = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($owner);
        $link = $resume->shareLinks()->create([
            'user_id' => $owner->id,
            'label' => 'Lien PDF limité',
            'is_active' => true,
            'password_hash' => Hash::make('motdepasse'),
        ]);

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->get(route('cv.share.pdf', ['token' => $link->token]))->assertForbidden();
        }

        $this->get(route('cv.share.pdf', ['token' => $link->token]))
            ->assertStatus(429)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_one_click_share_link_uses_auto_label_and_default_welcome_message(): void
    {
        $owner = User::factory()->create(['is_admin' => false, 'cv_studio_enabled' => true]);
        $resume = $this->makeResume($owner);

        Livewire::actingAs($owner)
            ->test(CvStudioEditor::class, ['resume' => $resume])
            ->call('openShareTab')
            ->assertSet('activeTab', 'pro')
            ->assertSet('proSubTab', 'share')
            ->set('newLinkLabel', '')
            ->set('newLinkRecipientName', '')
            ->set('newLinkRecipientCompany', '')
            ->set('newLinkWelcomeNote', '')
            ->call('createShareLink')
            ->assertHasNoErrors();

        $link = ResumeShareLink::where('resume_id', $resume->id)->firstOrFail();
        $this->assertStringStartsWith('Partage CV — ', $link->label);
        $this->assertNull($link->password_hash);
        $this->assertSame(ResumeShareLink::defaultWelcomeMessage('fr'), $link->welcome_note);
        $this->assertTrue($link->is_active);
        $this->assertNotNull($link->expires_at);

        $this->get(route('cv.share.show', ['token' => $link->token]))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Merci pour votre intérêt')
            ->assertSee('Études de cas')
            ->assertSee('Services')
            ->assertSee('apercu.pdf');
    }

    public function test_admin_can_view_share_links_and_timeline_in_filament(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $resume = $this->makeResume($admin);
        $link = $resume->shareLinks()->create([
            'user_id' => $admin->id,
            'label' => 'Cabinet Alpha',
            'is_active' => true,
        ]);
        $link->events()->create([
            'resume_id' => $resume->id,
            'visitor_key' => 'abc123',
            'event_type' => 'cv_opened',
            'path' => '/cv/partage/'.$link->token,
            'page_title' => 'CV consulté',
            'device_type' => 'desktop',
            'browser' => 'Chrome',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(\App\Filament\Resources\ResumeShareLinks\ResumeShareLinkResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Cabinet Alpha');

        $this->actingAs($admin)
            ->get(\App\Filament\Resources\ResumeShareLinks\ResumeShareLinkResource::getUrl('view', ['record' => $link]))
            ->assertOk()
            ->assertSee('Chronologie du parcours recruteur')
            ->assertSee('CV consulté');
    }
}
