<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use App\Livewire\ProposalFeedbackForm;
use App\Models\Inquiry;
use App\Models\Proposal;
use App\Models\SeoNotFoundLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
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
}
