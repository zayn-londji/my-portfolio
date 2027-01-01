<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ContentSeoAnalyzer;
use App\Services\SeoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BlogAndContentSeoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_premium_post_shows_intro_preview_full_toc_teaser_and_volume_proof_without_leaking_body(): void
    {
        $premiumPost = Post::create([
            'slug' => 'dossier-premium-seo-conversion',
            'title' => 'Dossier Premium : Architecture SEO complète',
            'excerpt' => 'Une synthèse actionnable pour structurer votre visibilité organique durablement.',
            'category' => 'Stratégie & Acquisition',
            'tags' => ['SEO', 'Architecture', 'Conversion'],
            'is_premium' => true,
            'price_cents' => 1900,
            'price_xaf' => 12000,
            'preview_paragraphs' => 2,
            'status' => 'published',
            'published_at' => now()->subHour(),
            'content_markdown' => <<<'MD'
Voici une introduction publique très claire qui explique le problème concret des entreprises.

Ce deuxième paragraphe pose le cadre et donne envie de découvrir la suite de la méthode.

## 1. Architecture secrète verrouillée

Contenu confidentiel numéro un SECRET_MARKER_ALPHA qui ne doit pas apparaître avant achat.

## 2. Plan d’exécution complet

Contenu confidentiel numéro deux SECRET_MARKER_BETA réservé aux acheteurs.
MD,
        ]);

        $response = $this->get(route('blog.show', $premiumPost))->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Extrait gratuit', $html);
        $this->assertStringContainsString('Au sommaire de ce dossier (2 sections)', $html);
        $this->assertStringContainsString('1. Architecture secrète verrouillée', $html);
        $this->assertStringContainsString('2. Plan d’exécution complet', $html);
        $this->assertStringContainsString('Réservé', $html);
        $this->assertStringContainsString('#debloquer-article', $html);
        $this->assertStringContainsString('Accès à vie', $html);
        $this->assertStringContainsString('property="article:tag" content="SEO"', $html);
        $this->assertStringContainsString('images/people/zayn-londji.webp', $html);

        // Locked body must NOT leak.
        $this->assertStringNotContainsString('SECRET_MARKER_ALPHA', $html);
        $this->assertStringNotContainsString('SECRET_MARKER_BETA', $html);
    }

    public function test_free_post_renders_full_clickable_toc_and_full_content(): void
    {
        $post = Post::published()->where('is_premium', false)->firstOrFail();
        $response = $this->get(route('blog.show', $post))->assertOk();

        $response->assertSee('Sommaire');
        $response->assertDontSee('Dossier Premium · Contenu réservé');
        $response->assertSee('images/people/zayn-londji.webp', false);
    }

    public function test_content_seo_analyzer_counts_links_images_keyword_density_and_suggestions(): void
    {
        $baseUrl = app(SeoService::class)->baseUrl();
        $analyzer = app(ContentSeoAnalyzer::class);

        $content = <<<MD
Le SEO technique reste un levier majeur pour [mes services digitaux](/services) et sur [le blog]({$baseUrl}/blog).

![Illustration SEO](/images/brand/og-default.png)

## Pourquoi le maillage compte

Selon [la doc Laravel](https://laravel.com/docs), un bon maillage facilite l’indexation. Écrivez à [contact](mailto:hello@zaynlondji.com) ou sautez [en haut](#top).

<a href="https://developers.google.com/search">Google Search Central</a>
MD;

        $links = $analyzer->analyzeLinks($content);
        $this->assertSame(2, $links['internal_count']);
        $this->assertSame(2, $links['external_count']);

        $report = $analyzer->analyzePostData([
            'title' => 'Guide SEO technique et maillage interne efficace',
            'slug' => 'guide-seo-technique-maillage',
            'excerpt' => 'Découvrez comment structurer votre SEO technique, votre maillage interne et vos sources externes pour mieux performer sur Google.',
            'content_markdown' => $content,
            'meta_title' => 'Guide SEO technique & maillage interne | Zayn LONDJI',
            'meta_description' => 'Découvrez comment structurer votre SEO technique, votre maillage interne et vos sources externes pour mieux performer durablement sur Google.',
            'focus_keyword' => 'seo technique',
            'cover_image' => 'blog/covers/test.webp',
            'cover_image_alt' => 'Schéma de maillage interne SEO',
        ]);

        $this->assertSame(2, $report['metrics']['internal_count']);
        $this->assertSame(2, $report['metrics']['external_count']);
        $this->assertSame(1, $report['metrics']['images_count']);
        $this->assertSame(0, $report['metrics']['images_missing_alt']);
        $this->assertGreaterThan(0, $report['keyword_count']);
        $this->assertGreaterThanOrEqual(75, $report['score']);

        $suggestions = $analyzer->suggestInternalLinks(
            title: 'Guide SEO technique et automatisation',
            content: $content,
            category: 'SEO & Acquisition',
            tags: ['SEO', 'Laravel'],
            focusKeyword: 'seo technique',
            excludePath: '/blog/guide-seo-technique-maillage',
            limit: 6,
        );

        $this->assertNotEmpty($suggestions);
        $servicesItem = collect($suggestions)->firstWhere('url', '/services');
        if ($servicesItem !== null) {
            $this->assertTrue($servicesItem['already_linked']);
        }
    }

    public function test_filament_admin_pages_expose_seo_score_links_and_internal_linking_tools(): void
    {
        $adminPath = '/'.config('app.admin_path');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $post = Post::published()->firstOrFail();

        $this->actingAs($admin)->get($adminPath.'/posts')
            ->assertOk()
            ->assertSee('Score SEO')
            ->assertSee('Liens int/ext');

        $this->actingAs($admin)->get($adminPath.'/posts/'.$post->slug.'/edit')
            ->assertOk()
            ->assertSee('Maillage interne')
            ->assertSee('Propositions de maillage interne')
            ->assertSee('Voir l’article');

        $this->actingAs($admin)->get($adminPath.'/case-studies')
            ->assertOk()
            ->assertSee('Score SEO')
            ->assertSee('Liens int/ext');

        $this->actingAs($admin)->get($adminPath.'/courses')
            ->assertOk()
            ->assertSee('Score SEO')
            ->assertSee('Liens int/ext');
    }

    public function test_blog_index_and_home_resolve_uploaded_post_cover_image_via_storage_url(): void
    {
        Post::create([
            'slug' => 'erp-leger-signaux-cover-test',
            'title' => 'Excel, notes papier et WhatsApp : tester la cover',
            'excerpt' => 'Article de test pour vérifier la résolution de l’URL de couverture sur /blog et /.',
            'category' => 'Systèmes & ERP',
            'cover_image' => 'blog/covers/sample-cover.jpeg',
            'cover_image_alt' => 'Schéma ERP léger',
            'content_markdown' => 'Contenu de test suffisamment clair.',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('/storage/blog/covers/sample-cover.jpeg', false)
            ->assertDontSee('src="blog/covers/sample-cover.jpeg"', false)
            ->assertSee('alt="Schéma ERP léger"', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/blog/covers/sample-cover.jpeg', false);
    }

    public function test_post_markdown_renders_responsive_table_wrapper_blockquote_links_and_checklist(): void
    {
        $post = Post::create([
            'slug' => 'markdown-editorial-formatting-test',
            'title' => 'Tester le rendu éditorial Markdown',
            'content_markdown' => <<<'MD'
> **À retenir :** Un encadré simple aide à respirer.

| Critère | Excel | ERP léger |
| --- | --- | --- |
| Accès équipe | Dispersé | Centralisé |

- [ ] Vérifier les justificatifs récents

Contactez-moi via [la page contact](/contact).
MD,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $html = $post->renderedHtml();

        $this->assertStringContainsString('<div class="article-table-wrap"><table>', $html);
        $this->assertStringContainsString('<blockquote>', $html);
        $this->assertStringContainsString('<a href="/contact">la page contact</a>', $html);
        $this->assertStringContainsString('<input disabled="" type="checkbox">', $html);
    }

    public function test_site_author_avatar_and_bio_propagate_globally_with_placeholder_fallback(): void
    {
        $post = Post::published()->where('is_premium', false)->firstOrFail();

        SiteSetting::setMany([
            'author_avatar' => 'brand/avatars/zayn-new.webp',
            'author_bio' => 'Architecte Systèmes & Croissance',
        ], 'site');

        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/brand/avatars/zayn-new.webp', false)
            ->assertSee('Architecte Systèmes &amp; Croissance', false);

        $this->get(route('blog.show', $post))
            ->assertOk()
            ->assertSee('/storage/brand/avatars/zayn-new.webp', false)
            ->assertSee('Architecte Systèmes &amp; Croissance', false);

        SiteSetting::setMany(['author_avatar' => ''], 'site');

        $this->get('/')
            ->assertOk()
            ->assertSee('/images/people/avatar-placeholder.svg', false)
            ->assertDontSee('images/people/zayn-londji.webp', false);

        $this->get(route('blog.show', $post))
            ->assertOk()
            ->assertSee('/images/people/avatar-placeholder.svg', false)
            ->assertDontSee('images/people/zayn-londji.webp', false);

        $adminPath = '/'.config('app.admin_path');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)
            ->get($adminPath.'/site-settings')
            ->assertOk()
            ->assertSee('Profil auteur')
            ->assertSee('Petite description');
    }
}
