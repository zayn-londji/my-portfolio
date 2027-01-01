<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use App\Livewire\ProposalFeedbackForm;
use App\Mail\AdminSecurityAlertMail;
use App\Models\Inquiry;
use App\Models\Proposal;
use App\Models\SeoNotFoundLog;
use App\Models\User;
use App\Services\MediaLibraryService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_pages_include_hardened_security_headers(): void
    {
        foreach (['/', '/contact'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
                ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        }
    }

    public function test_scanner_probes_are_classified_as_noise_and_never_logged_or_redirected(): void
    {
        $noisePaths = [
            '/_profiler/phpinfo',
            '/_environment',
            '/webroot/index.php/_environment',
            '/info',
            '/phpinfo',
            '/phpinfo.php~',
            '/clockwork/latest',
            '/_debugbar/open',
            '/horizon/api/stats',
            '/files',
            '/uploads',
            '/sites/default/files',
            '/web.config',
            '/administrator',
            '/graphql',
            '/docs/javascript_quick_start',
            '/docs/client_api_guide/client_events',
            '/docs/channels/server_api/authenticating_users',
            '/timeline/v2',
        ];

        foreach ($noisePaths as $path) {
            $this->assertTrue(SeoNotFoundLog::isNoisePath($path), "Expected noise path: {$path}");
        }

        foreach (['/_profiler/phpinfo', '/clockwork/latest', '/phpinfo.php~', '/docs/channels/server_api/authenticating_users'] as $probe) {
            $this->get($probe)->assertNotFound();
            $this->assertDatabaseMissing('seo_404_logs', ['path' => $probe]);
        }

        $this->get('/type_projet/creation-de-site-web')
            ->assertRedirect('/services')
            ->assertStatus(301);
    }

    public function test_contact_form_blocks_honeypot_and_rate_limits_spam(): void
    {
        $rateKey = 'contact-form:'.sha1('127.0.0.1');
        RateLimiter::clear($rateKey);

        // Honeypot silently succeeds without creating an Inquiry
        Livewire::test(ContactForm::class)
            ->set('name', 'Bot Spam')
            ->set('email', 'bot@spam.test')
            ->set('message', 'Buy cheap links right now on our website!')
            ->set('website', 'https://spam.example')
            ->call('submit')
            ->assertSet('submitted', true);

        $this->assertDatabaseMissing('inquiries', ['email' => 'bot@spam.test']);

        // 5 legitimate submissions allowed
        for ($i = 1; $i <= 5; $i++) {
            Livewire::test(ContactForm::class)
                ->set('name', "Client Test {$i}")
                ->set('email', "client{$i}@hardening.test")
                ->set('message', 'Bonjour, nous avons un projet web et SEO à discuter.')
                ->call('submit')
                ->assertHasNoErrors()
                ->assertSet('submitted', true);
        }

        // 6th submission blocked by rate limit
        Livewire::test(ContactForm::class)
            ->set('name', 'Client Test 6')
            ->set('email', 'client6@hardening.test')
            ->set('message', 'Bonjour, ceci devrait être bloqué par la limite.')
            ->call('submit')
            ->assertHasErrors(['message'])
            ->assertSet('submitted', false);

        $this->assertSame(0, Inquiry::where('email', 'client6@hardening.test')->count());
        RateLimiter::clear($rateKey);
    }

    public function test_checkout_and_proposal_feedback_enforce_rate_limits(): void
    {
        // Checkout POST throttle (15/min)
        $checkoutKey = 'paypal-throttle-test';
        for ($i = 0; $i < 15; $i++) {
            $resp = $this->post(route('checkout.paypal.create'), []);
            $this->assertNotSame(429, $resp->getStatusCode(), "Request {$i} should not be throttled");
        }
        $this->post(route('checkout.paypal.create'), [])->assertStatus(429);

        // ProposalFeedbackForm rate limit (8 per 10 min per proposal + IP)
        $proposal = Proposal::create([
            'client_name' => 'Rate Test Client',
            'status' => 'sent',
            'title' => 'Proposition Test Sécurité',
            'questions' => [],
        ]);
        $rateKey = 'proposal-feedback:'.$proposal->id.':'.sha1('127.0.0.1');
        RateLimiter::clear($rateKey);

        for ($i = 1; $i <= 8; $i++) {
            Livewire::test(ProposalFeedbackForm::class, ['proposal' => $proposal])
                ->set('respondentName', "Client {$i}")
                ->set('freeComment', 'Retour rapide.')
                ->call('submit')
                ->assertHasNoErrors()
                ->assertSet('submitted', true);
        }

        Livewire::test(ProposalFeedbackForm::class, ['proposal' => $proposal])
            ->set('respondentName', 'Client 9')
            ->set('freeComment', 'Tentative en trop.')
            ->call('submit')
            ->assertHasErrors(['freeComment'])
            ->assertSet('submitted', false);

        RateLimiter::clear($rateKey);
    }

    public function test_admin_login_sends_security_alert_email_and_deduplicates_rapid_repeats(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin', 'email' => 'admin-alert@zaynlondji.test']);
        $member = User::factory()->create(['is_admin' => false, 'role' => 'member', 'email' => 'member-alert@zaynlondji.test']);

        Cache::forget('admin-login-alert:'.$admin->id.':'.sha1('127.0.0.1'));

        // Non-admin login triggers no alert
        Event::dispatch(new Login('web', $member, false));
        Mail::assertNothingSent();

        // Admin login triggers 1 alert email
        Event::dispatch(new Login('web', $admin, false));
        Mail::assertSent(AdminSecurityAlertMail::class, 1);
        Mail::assertSent(AdminSecurityAlertMail::class, function (AdminSecurityAlertMail $mail) use ($admin): bool {
            return $mail->hasTo($admin->email)
                && $mail->alertType === 'login'
                && str_contains($mail->envelope()->subject, 'Connexion détectée');
        });

        // Rapid repeat from same IP within 60s is deduplicated
        Event::dispatch(new Login('web', $admin, false));
        Mail::assertSent(AdminSecurityAlertMail::class, 1);
    }

    public function test_repeated_failed_admin_logins_trigger_bruteforce_alert_email(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin', 'email' => 'admin-brute@zaynlondji.test']);
        $counterKey = 'admin-failed-login:'.$admin->id.':'.sha1('127.0.0.1');
        Cache::forget($counterKey);

        Event::dispatch(new Failed('web', $admin, ['email' => $admin->email]));
        Event::dispatch(new Failed('web', $admin, ['email' => $admin->email]));
        Mail::assertNothingSent();

        Event::dispatch(new Failed('web', $admin, ['email' => $admin->email]));
        Mail::assertSent(AdminSecurityAlertMail::class, 1);
        Mail::assertSent(AdminSecurityAlertMail::class, function (AdminSecurityAlertMail $mail) use ($admin): bool {
            return $mail->hasTo($admin->email)
                && $mail->alertType === 'failed_attempts'
                && $mail->failedAttempts === 3
                && str_contains($mail->envelope()->subject, '3 tentatives échouées');
        });

        Cache::forget($counterKey);
    }

    public function test_svg_sanitizer_rejects_xss_vectors_and_strips_editor_junk_on_upload(): void
    {
        $service = app(MediaLibraryService::class);
        Storage::disk('public')->deleteDirectory('media-test-svg');

        $vectors = [
            'script' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'foreign' => '<svg xmlns="http://www.w3.org/2000/svg"><foreignObject><div>xss</div></foreignObject></svg>',
            'onfocus' => '<svg xmlns="http://www.w3.org/2000/svg" onfocus="alert(1)"><circle r="10"/></svg>',
            'entity-js' => '<svg xmlns="http://www.w3.org/2000/svg"><a href="&#x6a;avascript:alert(1)"><rect width="10" height="10"/></a></svg>',
            'doctype-xxe' => '<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg">&xxe;</svg>',
            'animate' => '<svg xmlns="http://www.w3.org/2000/svg"><animate attributeName="x" values="0;1"/></svg>',
            'external-use' => '<svg xmlns="http://www.w3.org/2000/svg"><use href="https://evil.test/x.svg#a"/></svg>',
            'style-js' => '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10" style="background:url(javascript:alert(1))"/></svg>',
        ];

        foreach ($vectors as $name => $payload) {
            $badFile = UploadedFile::fake()->createWithContent("{$name}.svg", $payload);
            try {
                $service->upload($badFile, 'media-test-svg');
                $this->fail("Expected malicious SVG vector '{$name}' to be rejected.");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('SVG', $e->getMessage());
            }
        }

        // Valid SVG with editor junk gets cleaned and stored safely
        $messyValidSvg = <<<'SVG'
<?xml version="1.0" encoding="UTF-8"?>
<?xml-stylesheet type="text/xsl" href="evil.xsl"?>
<!-- generated by editor -->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:sodipodi="http://sodipodi.sourceforge.net/DTD/sodipodi-0.dtd" viewBox="0 0 24 24">
    <sodipodi:namedview id="base" pagecolor="#ffffff"/>
    <circle cx="12" cy="12" r="10" fill="#2563eb"/>
</svg>
SVG;

        $goodFile = UploadedFile::fake()->createWithContent('logo-clean.svg', $messyValidSvg);
        $uploaded = $service->upload($goodFile, 'media-test-svg');
        $stored = Storage::disk('public')->get($uploaded['path']);

        $this->assertIsString($stored);
        $this->assertStringContainsString('<svg', $stored);
        $this->assertStringContainsString('<circle', $stored);
        $this->assertStringNotContainsString('xml-stylesheet', $stored);
        $this->assertStringNotContainsString('generated by editor', $stored);
        $this->assertStringNotContainsString('namedview', $stored);

        Storage::disk('public')->deleteDirectory('media-test-svg');
    }

    public function test_csp_report_only_header_is_present_and_report_endpoint_logs_cleanly(): void
    {
        $response = $this->get('/')->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertNotSame('', $csp);
        $this->assertStringContainsString("worker-src 'self' blob:", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString('report-uri /api/csp-report', $csp);
        $this->assertFalse($response->headers->has('Content-Security-Policy'));

        $this->postJson('/api/csp-report', [
            'csp-report' => [
                'document-uri' => 'https://www.zaynlondji.com/',
                'violated-directive' => 'script-src-elem',
                'effective-directive' => 'script-src-elem',
                'blocked-uri' => 'https://example.test/bad.js',
                'source-file' => 'https://www.zaynlondji.com/',
                'line-number' => 12,
            ],
        ])->assertNoContent();
    }
}
