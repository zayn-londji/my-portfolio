<?php

namespace Tests\Feature;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\SeoNotFoundLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CacheMaintenanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoProAndCacheTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_rjlio_fixes_for_head_manifest_schema_and_auto_fitted_meta(): void
    {
        $post = Post::published()->firstOrFail();
        $postHtml = $this->get(route('blog.show', $post))->assertOk()->getContent();

        $this->assertStringNotContainsString('name="twitter:description"', $postHtml);
        $this->assertStringContainsString('rel="sitemap" type="application/xml"', $postHtml);
        $this->assertStringContainsString('property="article:author"', $postHtml);
        $this->assertStringContainsString('"speakable"', $postHtml);
        $this->assertStringContainsString('"@type":"SpeakableSpecification"', $postHtml);
        $this->assertStringContainsString('"image":"', $postHtml);

        $course = Course::published()->firstOrFail();
        $this->assertLessThanOrEqual(60, mb_strlen($course->resolvedMetaTitle()));
        $this->assertGreaterThanOrEqual(20, mb_strlen($course->resolvedMetaTitle()));

        $caseStudy = CaseStudy::published()->firstOrFail();
        $this->assertLessThanOrEqual(160, mb_strlen($caseStudy->resolvedMetaDescription()));

        $manifest = $this->get('/site.webmanifest')->assertOk();
        $decoded = json_decode($manifest->getContent(), true);
        $this->assertSame('/', $decoded['id']);
        $this->assertSame('ltr', $decoded['dir']);
        $this->assertNotEmpty($decoded['categories']);
        foreach ($decoded['icons'] as $icon) {
            $this->assertContains($icon['purpose'], ['any', 'maskable']);
        }
    }

    public function test_granular_indexation_controls_robots_and_sitemap(): void
    {
        SiteSetting::setMany([
            'seo_index_blog' => '0',
            'seo_index_posts' => '0',
            'seo_noindex_filtered_queries' => '1',
        ], 'seo');

        $this->get('/blog')->assertOk()->assertSee('content="noindex, follow"', false);

        $post = Post::published()->firstOrFail();
        $this->get(route('blog.show', $post))->assertOk()->assertSee('content="noindex, follow"', false);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString('/blog</loc>', $sitemap);
        $this->assertStringNotContainsString('/blog/'.$post->slug.'</loc>', $sitemap);

        // Filtered query gets noindex, follow automatically
        $this->get('/etudes-de-cas?categorie=SEO')
            ->assertOk()
            ->assertSee('content="noindex, follow"', false);
    }

    public function test_slug_change_creates_auto_301_flattens_chains_and_avoids_loops(): void
    {
        SiteSetting::setMany(['seo_auto_redirect_slug_change' => '1'], 'seo');

        $post = Post::create([
            'slug' => 'slug-initial-test',
            'title' => 'Article test slug redirect',
            'content_markdown' => 'Contenu de test.',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $post->update(['slug' => 'slug-v2-test']);

        $this->assertDatabaseHas('redirects', [
            'from_path' => '/blog/slug-initial-test',
            'to_url' => '/blog/slug-v2-test',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $post->update(['slug' => 'slug-v3-test']);

        $this->assertDatabaseHas('redirects', [
            'from_path' => '/blog/slug-initial-test',
            'to_url' => '/blog/slug-v3-test',
            'status_code' => 301,
        ]);
        $this->assertDatabaseHas('redirects', [
            'from_path' => '/blog/slug-v2-test',
            'to_url' => '/blog/slug-v3-test',
            'status_code' => 301,
        ]);

        // Reverting to initial slug deletes the inverse rule so no loop occurs.
        $post->update(['slug' => 'slug-initial-test']);
        $this->assertDatabaseMissing('redirects', [
            'from_path' => '/blog/slug-initial-test',
        ]);
    }

    public function test_404_auto_redirects_to_logical_parent_and_logs_monitor_entries(): void
    {
        SiteSetting::setMany([
            'seo_auto_redirect_parent' => '1',
            'seo_auto_redirect_parent_code' => '301',
            'seo_enable_404_monitor' => '1',
            'seo_404_fallback_home' => '0',
        ], 'seo');

        // Missing blog post redirects 301 to /blog and is logged
        $this->get('/blog/article-supprime-xyz-404')
            ->assertRedirect('/blog')
            ->assertStatus(301);

        $this->assertDatabaseHas('seo_404_logs', [
            'path' => '/blog/article-supprime-xyz-404',
            'redirected_to' => '/blog',
        ]);

        // Missing top-level page stays 404 (no soft-404) and is logged
        $this->get('/page-inconnue-xyz-404')->assertNotFound();

        $this->assertDatabaseHas('seo_404_logs', [
            'path' => '/page-inconnue-xyz-404',
            'redirected_to' => null,
        ]);

        // Scheduled/unpublished post must remain 404 (not redirected to /blog)
        Post::create([
            'slug' => 'future-scheduled-seo-post',
            'title' => 'Article programmé SEO',
            'content_markdown' => 'Bientôt publié.',
            'status' => 'published',
            'published_at' => now()->addDays(3),
        ]);

        $this->get('/blog/future-scheduled-seo-post')->assertNotFound();
    }

    public function test_indexnow_key_endpoint_serves_only_configured_key(): void
    {
        SiteSetting::setMany(['seo_indexnow_key' => 'abc1234567890def'], 'seo');

        $this->get('/indexnow-abc1234567890def.txt')
            ->assertOk()
            ->assertSee('abc1234567890def');

        $this->get('/indexnow-wrongkey123456.txt')->assertNotFound();
    }

    public function test_cache_manager_and_404_monitor_pages_and_cache_clearing(): void
    {
        $adminPath = '/'.config('app.admin_path');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)->get($adminPath.'/cache-manager')
            ->assertOk()
            ->assertSee('Cache &amp; Maintenance', false)
            ->assertSee('Purges ciblées');

        $this->actingAs($admin)->get($adminPath.'/seo-not-found-logs')
            ->assertOk()
            ->assertSee('Moniteur 404');

        $this->actingAs($admin)->get($adminPath.'/seo-manager')
            ->assertOk()
            ->assertSee('Indexation &amp; 301', false)
            ->assertSee('IndexNow');

        Cache::put('zayn_seo_sitemap_xml', '<urlset/>', 300);
        Cache::put(SiteSetting::CACHE_KEY, ['k' => 'v'], 300);
        Cache::put(Redirect::CACHE_KEY, [], 300);
        Cache::put('unrelated_application_cache_key', 'keep-me', 300);

        $service = app(CacheMaintenanceService::class);
        $this->assertTrue($service->status()['sitemap_cached']);

        $service->clearSeoCache();
        $this->assertFalse($service->status()['sitemap_cached']);
        $this->assertFalse($service->status()['redirects_cached']);
        $this->assertFalse($service->status()['settings_cached']);

        $service->clearApplicationCache();
        $this->assertSame('array', $service->status()['cache_driver']);
        $this->assertSame('keep-me', Cache::get('unrelated_application_cache_key'));
    }

    public function test_404_monitor_ignores_bot_scanners_and_keeps_real_404s(): void
    {
        SiteSetting::setMany([
            'seo_enable_404_monitor' => '1',
            'seo_404_fallback_home' => '0',
        ], 'seo');

        $botPaths = [
            '/.env',
            '/.env.production',
            '/wp-content/backup.sql',
            '/xmlrpc.php',
            '/vendor',
            '/node_modules',
            '/pnpm-lock.yaml',
        ];

        foreach ($botPaths as $path) {
            $this->get($path)->assertNotFound();
            $this->assertDatabaseMissing('seo_404_logs', ['path' => $path]);
        }

        $this->get('/ancienne-page-humaine-xyz')->assertNotFound();
        $this->assertDatabaseHas('seo_404_logs', [
            'path' => '/ancienne-page-humaine-xyz',
            'redirected_to' => null,
        ]);

        // Seed a noise row and verify purgeNoiseLogs removes only bot entries.
        \Illuminate\Support\Facades\DB::table('seo_404_logs')->insert([
            'path' => '/wp-content/old-dump.sql',
            'hits' => 3,
            'last_hit_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $deleted = SeoNotFoundLog::purgeNoiseLogs();
        $this->assertSame(1, $deleted);
        $this->assertDatabaseMissing('seo_404_logs', ['path' => '/wp-content/old-dump.sql']);
        $this->assertDatabaseHas('seo_404_logs', ['path' => '/ancienne-page-humaine-xyz']);
    }
}
