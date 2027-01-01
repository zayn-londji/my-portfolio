<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_native_tracking_tools_and_custom_scripts_render_in_expected_slots(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '1',
            'tracking_exclude_admins' => '1',
            'tracking_only_production' => '0',
            'tracking_clarity_id' => 'k9x8a7b6c5',
            'tracking_meta_pixel_id' => '123456789012345',
            'tracking_ga4_id' => 'g-abc12345',
            'tracking_gtm_id' => 'gtm-ab1234',
            'tracking_google_ads_id' => 'aw-987654321',
            'tracking_tiktok_pixel_id' => 'C1234567890ABCDE',
            'tracking_linkedin_partner_id' => '1234567',
            'tracking_hotjar_id' => '7654321',
            'tracking_plausible_domain' => 'ZaynLondji.com',
            'tracking_plausible_script_url' => '',
            'tracking_umami_website_id' => '123E4567-E89B-12D3-A456-426614174000',
            'tracking_umami_script_url' => '',
            'head_scripts' => '<meta name="custom-head-marker" content="head-ok">',
            'body_start_scripts' => '<!-- custom-body-start -->',
            'body_end_scripts' => '<!-- custom-body-end -->',
        ], 'site');

        $response = $this->get('/')->assertOk();
        $html = $response->getContent();

        $headEnd = strpos($html, '</head>');
        $bodyStart = strpos($html, '<body');
        $bodyEnd = strpos($html, '</body>');

        $this->assertNotFalse($headEnd);
        $this->assertNotFalse($bodyStart);
        $this->assertNotFalse($bodyEnd);

        $head = substr($html, 0, $headEnd);
        $body = substr($html, $bodyStart, $bodyEnd - $bodyStart);

        // Native <head> snippets
        $this->assertStringContainsString('https://www.clarity.ms/tag/', $head);
        $this->assertStringContainsString('"k9x8a7b6c5"', $head);
        $this->assertStringContainsString('connect.facebook.net/en_US/fbevents.js', $head);
        $this->assertStringContainsString("fbq('init', \"123456789012345\");", $head);
        $this->assertStringContainsString('googletagmanager.com/gtm.js', $head);
        $this->assertStringContainsString('"GTM-AB1234"', $head);
        $this->assertSame(1, substr_count($head, 'googletagmanager.com/gtag/js?id='));
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=G-ABC12345', $head);
        $this->assertStringContainsString("gtag('config', \"G-ABC12345\");", $head);
        $this->assertStringContainsString("gtag('config', \"AW-987654321\");", $head);
        $this->assertStringContainsString('analytics.tiktok.com/i18n/pixel/events.js', $head);
        $this->assertStringContainsString('ttq.load("C1234567890ABCDE");', $head);
        $this->assertStringContainsString('snap.licdn.com/li.lms-analytics/insight.min.js', $head);
        $this->assertStringContainsString('_linkedin_partner_id = "1234567";', $head);
        $this->assertStringContainsString('static.hotjar.com/c/hotjar-', $head);
        $this->assertStringContainsString('hjid:7654321', $head);
        $this->assertStringContainsString('data-domain="zaynlondji.com"', $head);
        $this->assertStringContainsString('src="https://plausible.io/js/script.js"', $head);
        $this->assertStringContainsString('src="https://cloud.umami.is/script.js"', $head);
        $this->assertStringContainsString('data-website-id="123e4567-e89b-12d3-a456-426614174000"', $head);
        $this->assertStringContainsString('custom-head-marker', $head);

        // Noscript & custom body slots
        $this->assertStringContainsString('https://www.googletagmanager.com/ns.html?id=GTM-AB1234', $body);
        $this->assertStringContainsString('https://www.facebook.com/tr?id=123456789012345&amp;ev=PageView&amp;noscript=1', $body);
        $this->assertStringContainsString('https://px.ads.linkedin.com/collect/?pid=1234567&amp;fmt=gif', $body);
        $this->assertStringContainsString('<!-- custom-body-start -->', $body);
        $this->assertStringContainsString('<!-- custom-body-end -->', $body);
        $this->assertGreaterThan(strpos($body, '<!-- custom-body-start -->'), strpos($body, '<!-- custom-body-end -->'));

        $this->assertCount(10, app(TrackingService::class)->activeTools());
    }

    public function test_umami_supports_custom_https_self_hosted_script_url(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '1',
            'tracking_only_production' => '0',
            'tracking_umami_website_id' => '123e4567-e89b-12d3-a456-426614174000',
            'tracking_umami_script_url' => 'https://analytics.zaynlondji.com/script.js',
        ], 'site');

        $this->get('/')
            ->assertOk()
            ->assertSee('src="https://analytics.zaynlondji.com/script.js"', false)
            ->assertSee('data-website-id="123e4567-e89b-12d3-a456-426614174000"', false);
    }

    public function test_master_toggle_disables_all_tracking_scripts(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '0',
            'tracking_clarity_id' => 'k9x8a7b6c5',
            'tracking_meta_pixel_id' => '123456789012345',
            'head_scripts' => '<meta name="custom-head-marker" content="blocked">',
            'body_start_scripts' => '<!-- blocked-start -->',
            'body_end_scripts' => '<!-- blocked-end -->',
        ], 'site');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('clarity.ms/tag/', false)
            ->assertDontSee('fbevents.js', false)
            ->assertDontSee('custom-head-marker', false)
            ->assertDontSee('<!-- blocked-start -->', false)
            ->assertDontSee('<!-- blocked-end -->', false);
    }

    public function test_exclude_admins_suppresses_tracking_for_admins_but_not_guests_or_members(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '1',
            'tracking_exclude_admins' => '1',
            'tracking_only_production' => '0',
            'tracking_clarity_id' => 'k9x8a7b6c5',
            'head_scripts' => '<meta name="custom-head-marker" content="active">',
        ], 'site');

        $this->get('/')->assertOk()->assertSee('clarity.ms/tag/', false)->assertSee('custom-head-marker', false);

        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        $this->actingAs($member)->get('/')->assertOk()->assertSee('clarity.ms/tag/', false);

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get('/')->assertOk()
            ->assertDontSee('clarity.ms/tag/', false)
            ->assertDontSee('custom-head-marker', false);

        SiteSetting::setMany(['tracking_exclude_admins' => '0'], 'site');
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('clarity.ms/tag/', false);
    }

    public function test_only_production_toggle_suppresses_tracking_outside_production(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '1',
            'tracking_only_production' => '1',
            'tracking_clarity_id' => 'k9x8a7b6c5',
            'head_scripts' => '<meta name="custom-head-marker" content="prod-only">',
        ], 'site');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('clarity.ms/tag/', false)
            ->assertDontSee('custom-head-marker', false);
    }

    public function test_should_track_excludes_admin_livewire_api_and_private_routes(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '1',
            'tracking_only_production' => '0',
            'tracking_exclude_private_routes' => '1',
            'tracking_clarity_id' => 'k9x8a7b6c5',
            'head_scripts' => '<meta name="custom-head-marker" content="private-check">',
            'body_end_scripts' => '<!-- custom-body-end-private-check -->',
        ], 'site');
        $service = app(TrackingService::class);

        $adminPath = '/'.config('app.admin_path');
        $this->assertFalse($service->shouldTrack(Request::create('/admin/seo-manager')));
        $this->assertFalse($service->shouldTrack(Request::create($adminPath.'/seo-manager')));
        $this->assertFalse($service->shouldTrack(Request::create('/livewire/update', 'POST')));
        $this->assertFalse($service->shouldTrack(Request::create('/api/ping')));
        $this->assertFalse($service->shouldTrack(Request::create('/connexion')));
        $this->assertFalse($service->shouldTrack(Request::create('/inscription')));
        $this->assertFalse($service->shouldTrack(Request::create('/mon-espace')));
        $this->assertFalse($service->shouldTrack(Request::create('/mon-espace/profil')));
        $this->assertTrue($service->shouldTrack(Request::create('/')));

        $this->get('/')
            ->assertOk()
            ->assertSee('clarity.ms/tag/', false)
            ->assertSee('custom-head-marker', false)
            ->assertSee('<!-- custom-body-end-private-check -->', false);

        $this->get('/connexion')
            ->assertOk()
            ->assertDontSee('clarity.ms/tag/', false)
            ->assertDontSee('custom-head-marker', false)
            ->assertDontSee('<!-- custom-body-end-private-check -->', false);

        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        $this->actingAs($member)->get('/mon-espace')
            ->assertOk()
            ->assertDontSee('clarity.ms/tag/', false)
            ->assertDontSee('custom-head-marker', false)
            ->assertDontSee('<!-- custom-body-end-private-check -->', false);

        SiteSetting::setMany(['tracking_exclude_private_routes' => '0'], 'site');

        $this->app['auth']->forgetGuards();
        $this->get('/connexion')
            ->assertOk()
            ->assertSee('clarity.ms/tag/', false);
        $this->assertFalse($service->shouldTrack(Request::create('/admin')));
        $this->assertFalse($service->shouldTrack(Request::create('/'.config('app.admin_path'))));
        $this->assertFalse($service->shouldTrack(Request::create('/livewire/update', 'POST')));
    }

    public function test_domain_verification_meta_tags_render_even_when_tracking_is_disabled(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '0',
            'seo_google_verification' => 'gsc-token-123',
            'seo_bing_verification' => 'bing-token-456',
            'seo_meta_verification' => 'meta-token-789',
        ], 'site');

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="google-site-verification" content="gsc-token-123">', false)
            ->assertSee('<meta name="msvalidate.01" content="bing-token-456">', false)
            ->assertSee('<meta name="facebook-domain-verification" content="meta-token-789">', false);
    }

    public function test_malformed_or_xss_tracking_ids_are_rejected_safely(): void
    {
        SiteSetting::setMany([
            'tracking_enabled' => '1',
            'tracking_only_production' => '0',
            'tracking_clarity_id' => '</script><script>alert(1)</script>',
            'tracking_meta_pixel_id' => '12345" onerror="alert(1)',
            'tracking_ga4_id' => 'javascript:alert(1)',
            'tracking_gtm_id' => 'GTM-BAD<script>',
            'tracking_google_ads_id' => 'AW-notdigits',
            'tracking_tiktok_pixel_id' => 'bad id!',
            'tracking_linkedin_partner_id' => 'abc123',
            'tracking_hotjar_id' => '123<script>',
            'tracking_plausible_domain' => 'zaynlondji.com',
            'tracking_plausible_script_url' => 'javascript:alert(1)',
            'tracking_umami_website_id' => 'not-a-uuid<script>',
            'tracking_umami_script_url' => 'javascript:alert(1)',
        ], 'site');

        $response = $this->get('/')->assertOk();
        $response->assertDontSee('alert(1)', false);
        $response->assertDontSee('clarity.ms/tag/', false);
        $response->assertDontSee('fbevents.js', false);
        $response->assertDontSee('googletagmanager.com', false);
        $response->assertDontSee('analytics.tiktok.com', false);
        $response->assertDontSee('snap.licdn.com', false);
        $response->assertDontSee('static.hotjar.com', false);
        $response->assertDontSee('data-domain="zaynlondji.com"', false);
        $response->assertDontSee('data-website-id', false);
        $this->assertSame([], app(TrackingService::class)->activeTools());
    }

    public function test_admin_can_access_site_settings_tracking_configuration(): void
    {
        $adminPath = '/'.config('app.admin_path');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)
            ->get($adminPath.'/site-settings')
            ->assertOk()
            ->assertSee('Tracking, Pixels &amp; Scripts', false)
            ->assertSee('Microsoft Clarity')
            ->assertSee('Meta / Facebook Pixel')
            ->assertSee('Umami Analytics')
            ->assertSee('Meta Domain Verification');

        $this->actingAs($admin)
            ->get($adminPath.'/seo-manager')
            ->assertOk()
            ->assertSee('Code Meta Domain Verification');
    }
}
