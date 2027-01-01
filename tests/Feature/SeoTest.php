<?php

namespace Tests\Feature;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_sitemap_xml_is_valid_and_excludes_draft_and_noindex(): void
    {
        Post::create([
            'slug' => 'seo-indexed-post',
            'title' => 'Article indexable SEO',
            'content_markdown' => 'Contenu indexable',
            'status' => 'published',
            'published_at' => now()->subHour(),
            'robots_noindex' => false,
        ]);

        Post::create([
            'slug' => 'seo-noindex-post',
            'title' => 'Article exclu noindex',
            'content_markdown' => 'Contenu privé',
            'status' => 'published',
            'published_at' => now()->subHour(),
            'robots_noindex' => true,
        ]);

        Post::create([
            'slug' => 'seo-draft-post',
            'title' => 'Article brouillon',
            'content_markdown' => 'Brouillon',
            'status' => 'draft',
            'robots_noindex' => false,
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);

        $content = $response->getContent();
        $this->assertStringContainsString('/services', $content);
        $this->assertStringContainsString('/etudes-de-cas', $content);
        $this->assertStringContainsString('/formations', $content);
        $this->assertStringContainsString('/blog/seo-indexed-post', $content);
        $this->assertStringNotContainsString('/blog/seo-noindex-post', $content);
        $this->assertStringNotContainsString('/blog/seo-draft-post', $content);
    }

    public function test_robots_txt_is_dynamic_and_respects_ai_crawler_toggle(): void
    {
        SiteSetting::setMany(['seo_allow_ai_crawlers' => '1'], 'seo');
        $res = $this->get('/robots.txt')->assertOk();
        $this->assertStringContainsString('text/plain', (string) $res->headers->get('Content-Type'));
        $res->assertSee('Sitemap:');
        $res->assertSee('GPTBot');
        $res->assertSee('Disallow: /admin');
        $res->assertDontSee(config('app.admin_path'));

        SiteSetting::setMany(['seo_allow_ai_crawlers' => '0'], 'seo');
        $resBlocked = $this->get('/robots.txt')->assertOk();
        $this->assertStringContainsString("User-agent: GPTBot\nDisallow: /", str_replace("\r\n", "\n", $resBlocked->getContent()));
    }

    public function test_llms_txt_and_webmanifest_endpoints(): void
    {
        SiteSetting::setMany(['seo_enable_llms_txt' => '1'], 'seo');
        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('Zayn LONDJI')
            ->assertSee('/services');

        SiteSetting::setMany(['seo_enable_llms_txt' => '0'], 'seo');
        $this->get('/llms.txt')->assertNotFound();

        $manifest = $this->get('/site.webmanifest')->assertOk();
        $this->assertStringContainsString('application/manifest+json', (string) $manifest->headers->get('Content-Type'));
        $decoded = json_decode($manifest->getContent(), true);
        $this->assertIsArray($decoded);
        $this->assertSame('#0d1118', $decoded['theme_color']);
        $this->assertNotEmpty($decoded['icons']);
    }

    public function test_head_meta_canonical_og_twitter_and_json_ld_on_key_pages(): void
    {
        $home = $this->get('/')->assertOk();
        $home->assertSee('rel="canonical"', false);
        $home->assertSee('property="og:title"', false);
        $home->assertSee('property="og:description"', false);
        $home->assertSee('property="og:image"', false);
        $home->assertSee('property="og:type" content="website"', false);
        $home->assertSee('name="twitter:card" content="summary_large_image"', false);
        $home->assertSee('rel="apple-touch-icon"', false);
        $home->assertSee('rel="manifest"', false);
        $home->assertSee('application/ld+json', false);
        $home->assertSee('"@type":"WebSite"', false);
        $home->assertSee('"@type":"Person"', false);
        $home->assertSee('"@type":"FAQPage"', false);

        $caseStudy = CaseStudy::firstOrFail();
        $this->get(route('case-studies.show', $caseStudy))
            ->assertOk()
            ->assertSee('"@type":"CreativeWork"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $course = Course::firstOrFail();
        $this->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('"@type":"Course"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $post = Post::published()->firstOrFail();
        $this->get(route('blog.show', $post))
            ->assertOk()
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('article:published_time', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $this->get('/blog')
            ->assertOk()
            ->assertDontSee('&amp;amp;', false)
            ->assertSee('<title>Blog Stratégie, SEO &amp; IA — Zayn LONDJI</title>', false);
    }

    public function test_case_studies_index_canonical_strips_filter_query_string(): void
    {
        $response = $this->get('/etudes-de-cas?categorie=SEO')->assertOk();
        $response->assertSee('<link rel="canonical" href="'.route('case-studies.index').'">', false);
    }

    public function test_private_pages_and_noindex_content_emit_noindex_meta(): void
    {
        $bufferLevel = ob_get_level();
        $this->get('/connexion')->assertOk()->assertSee('content="noindex, nofollow"', false);
        $this->assertSame($bufferLevel, ob_get_level());
        $this->get('/inscription')->assertOk()->assertSee('content="noindex, nofollow"', false);
        $this->assertSame($bufferLevel, ob_get_level());

        $user = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        $this->actingAs($user)->get('/mon-espace')->assertOk()->assertSee('content="noindex, nofollow"', false);
        $this->assertSame($bufferLevel, ob_get_level());

        $noindexPost = Post::create([
            'slug' => 'post-hidden-from-google',
            'title' => 'Article caché',
            'content_markdown' => 'Texte',
            'status' => 'published',
            'published_at' => now()->subMinute(),
            'robots_noindex' => true,
        ]);

        $this->get(route('blog.show', $noindexPost))
            ->assertOk()
            ->assertSee('content="noindex, nofollow"', false);
        // Close any buffer left by this rendered Blade response before PHPUnit tears down the test.
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }
    }

    public function test_seo_redirects_middleware_handles_301_302_410_and_counts_hits(): void
    {
        $r301 = Redirect::create([
            'from_path' => '/Ancien-Service/',
            'to_url' => '/services',
            'status_code' => 301,
            'is_active' => true,
        ]);
        Redirect::create([
            'from_path' => '/promo-temp',
            'to_url' => '/formations',
            'status_code' => 302,
            'is_active' => true,
        ]);
        Redirect::create([
            'from_path' => '/page-supprimee',
            'status_code' => 410,
            'is_active' => true,
        ]);

        $this->get('/ancien-service')->assertRedirect('/services')->assertStatus(301);
        $this->get('/promo-temp')->assertRedirect('/formations')->assertStatus(302);
        $this->get('/page-supprimee')->assertStatus(410);

        $r301->refresh();
        $this->assertSame(1, $r301->hits);
        $this->assertNotNull($r301->last_hit_at);
    }

    public function test_admin_can_access_seo_center_redirects_and_upgraded_forms(): void
    {
        $adminPath = '/'.config('app.admin_path');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)->get($adminPath.'/seo-manager')
            ->assertOk()
            ->assertSee('Centre de pilotage SEO')
            ->assertSee('zseo-kpi-grid', false)
            ->assertSee('--zseo-surface', false);
        $this->actingAs($admin)->get($adminPath.'/redirects')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/redirects/create')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/case-studies/create')->assertOk()->assertSee('SEO & Aperçu SERP');
        $this->actingAs($admin)->get($adminPath.'/courses/create')->assertOk()->assertSee('SEO & Aperçu SERP');
    }

    public function test_static_robots_file_is_removed(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    public function test_legacy_wordpress_urls_redirect_301_to_new_routes(): void
    {
        $expected = [
            '/me-contacter/' => '/contact',
            '/category/seo/' => '/blog',
            '/realisations/' => '/etudes-de-cas',
            '/realisations/inko-app-site-web-vitrine/' => '/etudes-de-cas/inko-app-univers-tatouage-branding-web',
            '/realisations/site-wordpress-seo-pour-drilcon-group-forage-btp-au-cameroun/' => '/etudes-de-cas/drilcon-group-erp-metier-et-seo',
            '/realisations/site-web-assako-sarl-btp-securite/' => '/etudes-de-cas',
            '/realisations/ati-cm-site-wordpress-formation-it-douala/' => '/etudes-de-cas',
            '/drupal-vs-wordpress-en-2026-comparaison-complete-guide-debutant/' => '/blog',
        ];

        foreach ($expected as $from => $to) {
            $this->get($from)->assertRedirect($to)->assertStatus(301);
            $this->get(rtrim($from, '/'))->assertRedirect($to)->assertStatus(301);
        }
    }

    public function test_redirect_middleware_rejects_protocol_relative_and_unsafe_destinations(): void
    {
        Redirect::create([
            'from_path' => '/protocol-relative',
            'to_url' => '//attacker.example/path',
            'status_code' => 301,
            'is_active' => true,
        ]);
        Redirect::create([
            'from_path' => '/javascript-target',
            'to_url' => 'javascript:alert(1)',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $protocolRelative = $this->get('/protocol-relative');
        $this->assertFalse($protocolRelative->isRedirection());
        $javascript = $this->get('/javascript-target');
        $this->assertFalse($javascript->isRedirection());
    }

    public function test_redirect_middleware_does_not_follow_redirect_cycles(): void
    {
        Redirect::create(['from_path' => '/cycle-a', 'to_url' => '/cycle-b', 'is_active' => true]);
        Redirect::create(['from_path' => '/cycle-b', 'to_url' => '/cycle-a', 'is_active' => true]);

        $response = $this->get('/cycle-a');
        $this->assertFalse($response->isRedirection());
    }

    public function test_destination_page_options_and_empty_destination_defaults_to_root(): void
    {
        $seo = app(\App\Services\SeoService::class);
        $options = $seo->destinationPageOptions();

        $this->assertArrayHasKey('Pages principales', $options);
        $this->assertArrayHasKey('Études de cas', $options);
        $this->assertArrayHasKey('Formations', $options);
        $this->assertArrayHasKey('Articles de blog', $options);
        $this->assertArrayHasKey('Pages légales', $options);
        $this->assertArrayHasKey('/', $options['Pages principales']);
        $this->assertArrayHasKey('/contact', $options['Pages principales']);
        $this->assertTrue($seo->hasDestinationPageOption('/services'));

        $caseStudy = CaseStudy::published()->firstOrFail();
        $this->assertTrue($seo->hasDestinationPageOption('/etudes-de-cas/'.$caseStudy->slug));

        $course = Course::published()->firstOrFail();
        $this->assertTrue($seo->hasDestinationPageOption('/formations/'.$course->slug));

        $post = Post::published()->firstOrFail();
        $this->assertTrue($seo->hasDestinationPageOption('/blog/'.$post->slug));

        $redirect = Redirect::create([
            'from_path' => '/ancienne-landing-vide',
            'to_url' => '',
            'status_code' => 301,
            'is_active' => true,
        ]);
        $redirect->refresh();
        $this->assertSame('/', $redirect->to_url);
        $this->get('/ancienne-landing-vide')->assertRedirect('/')->assertStatus(301);

        $adminPath = '/'.config('app.admin_path');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->get($adminPath.'/redirects/create')
            ->assertOk()
            ->assertSee('Choisir une page du site (recherche)');
        $this->actingAs($admin)->get($adminPath.'/seo-not-found-logs')->assertOk();
    }
}
