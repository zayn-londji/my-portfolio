<?php

namespace Tests\Feature;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ZaynSiteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_public_pages_render_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('Zayn LONDJI');
        $this->get('/etudes-de-cas')->assertOk()->assertSee('Marius Feudjio');
        $this->get('/services')->assertOk()->assertSee('Développement Web WordPress');
        $this->get('/formations')->assertOk()->assertSee('Système SEO');
        $this->get('/blog')->assertOk()->assertSee('Articles libres');
        $this->get('/a-propos')->assertOk()->assertSee('Hello SEM');
        $this->get('/contact')->assertOk()->assertSee('Présentez votre besoin');

        $caseStudy = CaseStudy::firstOrFail();
        $this->get(route('case-studies.show', $caseStudy))->assertOk();

        $course = Course::firstOrFail();
        $this->get(route('courses.show', $course))->assertOk();

        $premiumPost = Post::where('is_premium', true)->firstOrFail();
        $this->get(route('blog.show', $premiumPost))
            ->assertOk()
            ->assertSee('Dossier Premium');
    }

    public function test_ai_blog_publish_api_requires_auth_and_creates_post(): void
    {
        $this->postJson('/api/v1/posts', [
            'title' => 'Unauthorized test',
            'content_markdown' => 'Body',
        ])->assertUnauthorized();

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['posts:publish']);

        $response = $this->postJson('/api/v1/posts', [
            'title' => 'Test Publication IA Automatisée',
            'content_markdown' => "## Test\n\nPublié en 1 clic depuis Antigravity.",
            'category' => 'IA & Automatisation',
            'status' => 'published',
            'published_via' => 'antigravity',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.published_via', 'antigravity');

    }

    public function test_non_admin_cannot_mutate_posts_even_with_publish_ability(): void
    {
        $post = Post::create([
            'slug' => 'api-protected-post',
            'title' => 'Article protégé',
            'content_markdown' => 'Contenu existant',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        Sanctum::actingAs($member, ['posts:publish']);

        $this->postJson('/api/v1/posts', [
            'title' => 'Publication refusée',
            'content_markdown' => 'Contenu',
        ])->assertForbidden();

        $this->putJson('/api/v1/posts/'.$post->slug, ['title' => 'Modification refusée'])
            ->assertForbidden();
        $this->deleteJson('/api/v1/posts/'.$post->slug)->assertForbidden();

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Article protégé',
        ]);
    }

    public function test_admin_requires_publish_ability(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, []);

        $this->postJson('/api/v1/posts', [
            'title' => 'Publication refusée',
            'content_markdown' => 'Contenu',
        ])->assertForbidden();
    }

    public function test_publish_posts_gate_requires_admin_and_token_ability(): void
    {
        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        Sanctum::actingAs($member, ['posts:publish']);
        $this->assertFalse(Gate::forUser($member)->allows('publish-posts'));

        $adminWithoutAbility = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($adminWithoutAbility, []);
        $this->assertFalse(Gate::forUser($adminWithoutAbility)->allows('publish-posts'));

        $authorizedAdmin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($authorizedAdmin, ['posts:publish']);
        $this->assertTrue(Gate::forUser($authorizedAdmin)->allows('publish-posts'));
    }

    public function test_api_reads_only_published_posts_and_bounds_pagination(): void
    {
        $this->freezeTime();

        $visiblePost = Post::create([
            'slug' => 'api-visible-post',
            'title' => 'Article publié',
            'content_markdown' => 'Contenu public',
            'status' => 'published',
            'published_at' => now(),
        ]);
        Post::create([
            'slug' => 'api-draft-post',
            'title' => 'Brouillon privé',
            'content_markdown' => 'Contenu privé',
            'status' => 'draft',
        ]);
        Post::create([
            'slug' => 'api-scheduled-post',
            'title' => 'Article programmé',
            'content_markdown' => 'Contenu futur',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['posts:publish']);

        $response = $this->getJson('/api/v1/posts');
        $response->assertOk()->assertJsonFragment(['slug' => $visiblePost->slug]);
        $response->assertJsonMissing(['slug' => 'api-draft-post']);
        $response->assertJsonMissing(['slug' => 'api-scheduled-post']);

        $this->getJson('/api/v1/posts/api-draft-post')->assertNotFound();
        $this->getJson('/api/v1/posts/api-scheduled-post')->assertNotFound();
        $this->getJson('/api/v1/posts?per_page=101')->assertUnprocessable();

        $this->get('/blog/api-scheduled-post')->assertNotFound();
    }

    public function test_admin_api_update_handles_editorial_fields_and_draft_transition(): void
    {
        $post = Post::create([
            'slug' => 'api-editorial-post',
            'title' => 'Article éditorial',
            'content_markdown' => 'Contenu initial',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['posts:publish']);

        $this->freezeTime();

        $this->patchJson('/api/v1/posts/'.$post->slug, [
            'subtitle' => 'Sous-titre mis à jour',
            'video_embed_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'show_toc' => false,
            'key_takeaways' => [['point' => 'Point essentiel']],
            'faq_items' => [['question' => 'Question ?', 'answer' => 'Réponse détaillée']],
            'status' => 'draft',
        ])->assertOk();

        $post->refresh();
        $this->assertSame('Sous-titre mis à jour', $post->subtitle);
        $this->assertFalse($post->show_toc);
        $this->assertNull($post->published_at);
        $this->assertSame('draft', $post->status);

        $this->patchJson('/api/v1/posts/'.$post->slug, [
            'status' => 'published',
        ])->assertOk();

        $post->refresh();
        $this->assertSame('published', $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertTrue($post->published_at->lte(now()));
    }

    public function test_post_video_embed_accepts_only_supported_secure_sources(): void
    {
        $post = new Post(['video_embed_url' => 'https://youtu.be/dQw4w9WgXcQ']);
        $this->assertSame([
            'type' => 'youtube',
            'url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0',
        ], $post->videoEmbed());

        $post->video_embed_url = 'https://example.com/video.mp4';
        $this->assertSame([
            'type' => 'mp4',
            'url' => 'https://example.com/video.mp4',
        ], $post->videoEmbed());

        $post->video_embed_url = 'javascript:alert(1)';
        $this->assertNull($post->videoEmbed());
    }

    public function test_phase2_homepage_flexibility_and_curated_case_studies(): void
    {
        \App\Models\SiteSetting::setMany([
            'home_hero_title' => 'Titre Hero Pilotable.',
            'home_hero_card_badge' => 'Projet phare',
        ], 'site');

        $home = $this->get('/')->assertOk();
        $home->assertSee('Titre');
        $home->assertSee('Hero');
        $home->assertSee('Pilotable.');
        $home->assertDontSee('Fondateur de Hello SEM');

        $this->get('/services')->assertOk()->assertDontSee('Fondateur de Hello SEM');
        $this->get('/a-propos')->assertOk()->assertSee('Hello SEM')->assertDontSee('Fondateur de Hello SEM');

        $index = $this->get('/etudes-de-cas')->assertOk();
        $index->assertSee('Ma’în al-’Ilm');
        $index->assertSee('Hello SEM');
        $index->assertSee('Mixxit');
        $index->assertDontSee('Zayn Motion Studio');

        $this->get(route('case-studies.show', 'main-al-ilm-plateforme-educative-et-carte-mosquees'))->assertOk()->assertSee('Ma’în al-’Ilm');
        $this->get(route('case-studies.show', 'hello-sem-sites-web-seo-campagnes-publicitaires'))->assertOk()->assertSee('Hello SEM');
        $this->get(route('case-studies.show', 'mixxit-refonte-wordpress-elementor-et-zoho-crm'))->assertOk()->assertSee('Elementor')->assertSee('Zoho')->assertDontSee('Divi');

        $drilcon = CaseStudy::where('slug', 'drilcon-group-erp-metier-et-seo')->firstOrFail();
        $drilcon->update(['is_hero_featured' => true, 'hero_badge' => 'À la une Hero']);
        $this->get('/')->assertOk()->assertSee('À la une Hero')->assertSee('Drilcon Group');
    }

    public function test_homepage_hides_video_copy_when_disabled_and_public_images_exist(): void
    {
        \App\Models\SiteSetting::setMany([
            'home_show_video_service' => '0',
        ], 'site');

        $response = $this->get('/')->assertOk();
        $response->assertDontSee('Motion Design');
        $response->assertDontSee('montage vidéo');
        $response->assertSee('Trop de tâches manuelles');

        $html = $response->getContent();
        preg_match_all('/images\/[a-zA-Z0-9_\-\/\.]+/', $html, $matches);
        foreach (array_unique($matches[0]) as $relPath) {
            $this->assertFileExists(public_path($relPath), "Missing public image: {$relPath}");
        }
    }

    public function test_import_post_command_imports_markdown_draft_and_can_publish(): void
    {
        $slug = 'test-import-studio-markdown';
        $tmpFile = tempnam(sys_get_temp_dir(), 'zayn_post_').'.md';

        $content = <<<'MD'
---json
{
  "title": "Guide test import studio Markdown",
  "slug": "test-import-studio-markdown",
  "subtitle": "Validation automatisée du workflow MEGA vers Filament.",
  "excerpt": "Un test vérifiant l’import complet d’un brouillon premium avec paywall EUR/XAF.",
  "category": "IA & Automatisation",
  "tags": ["Laravel", "MEGA", "Workflow"],
  "is_premium": true,
  "price_cents": 200,
  "price_xaf": 1500,
  "preview_paragraphs": 2,
  "paywall_title": "Débloquez le guide complet",
  "paywall_benefits": ["Checklist complète", "Architecture détaillée"],
  "key_takeaways": ["Un fichier Markdown par article", "Import en brouillon par défaut"],
  "faq_items": [
    {"question": "Est-ce synchronisé via MEGA ?", "answer": "Oui, chaque brouillon vit dans 02_BROUILLONS."}
  ],
  "focus_keyword": "import studio markdown",
  "meta_title": "Guide test import studio | Zayn LONDJI",
  "meta_description": "Test complet de la commande Artisan zayn:import-post."
}
---

Premier paragraphe d’introduction gratuit qui pose clairement le contexte.

Deuxième paragraphe gratuit avant la coupure du paywall.

## Section réservée aux acheteurs

Contenu détaillé de la section premium avec la méthode complète.
MD;

        file_put_contents($tmpFile, $content);

        try {
            $this->artisan('zayn:import-post', ['file' => $tmpFile])
                ->assertSuccessful();

            $post = Post::where('slug', $slug)->firstOrFail();
            $this->assertSame('draft', $post->status);
            $this->assertNull($post->published_at);
            $this->assertTrue($post->is_premium);
            $this->assertSame(200, $post->price_cents);
            $this->assertSame(1500, $post->price_xaf);
            $this->assertSame(['Checklist complète', 'Architecture détaillée'], $post->paywall_benefits);
            $this->assertSame(['Un fichier Markdown par article', 'Import en brouillon par défaut'], $post->key_takeaways);
            $this->assertCount(1, $post->faq_items);
            $this->assertSame('import studio markdown', $post->focus_keyword);
            $this->assertGreaterThanOrEqual(1, $post->reading_time_minutes);

            $this->artisan('zayn:import-post', ['file' => $tmpFile, '--publish' => true])
                ->assertSuccessful();

            $post->refresh();
            $this->assertSame('published', $post->status);
            $this->assertNotNull($post->published_at);

            $this->get(route('blog.show', $post))
                ->assertOk()
                ->assertSee('Guide test import studio Markdown')
                ->assertSee('Débloquez le guide complet');
        } finally {
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    public function test_enriched_case_study_renders_markdown_steps_tools_gallery_and_strips_unsafe_html(): void
    {
        $caseStudy = CaseStudy::create([
            'slug' => 'test-enriched-case-study',
            'title' => 'Étude de cas enrichie pour test automatisé',
            'client_name' => 'Client Test Enrichi',
            'industry' => 'Industrie & BTP',
            'timeline' => '3 mois',
            'role' => 'Stratégie digitale, SEO & ERP Laravel',
            'location' => 'Cameroun',
            'category' => 'ERP & Outils Métier',
            'summary' => 'Résumé clair de l’étude de cas enrichie.',
            'challenge' => "Contexte initial complexe.\n\n- Suivi dispersé\n- Calculs manuels\n\n<script>alert('xss')</script>",
            'solution' => 'Déploiement progressif relié à [mes services digitaux](/services).',
            'results' => "### Impact mesuré\n\n- Centralisation **complète** des opérations\n- Visibilité accrue sur les chantiers",
            'key_steps' => [
                ['title' => 'Audit terrain', 'detail' => 'Cartographie des flux existants.'],
                ['title' => 'Déploiement ERP', 'detail' => 'Mise en production progressive.'],
            ],
            'deliverables' => ['ERP Laravel', 'Stratégie SEO'],
            'tools' => ['Laravel 12', 'MySQL', 'mPDF'],
            'metrics' => [
                ['value' => '1', 'suffix' => ' ERP', 'label' => 'Plateforme centrale'],
            ],
            'cover_image' => '/images/mockups/drilcon-group.webp',
            'gallery' => [
                [
                    'image' => '/images/case-studies/ogti-fire-training.webp',
                    'caption' => 'Capture de démonstration validée',
                    'alt' => 'Capture de test',
                ],
            ],
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('case-studies.show', $caseStudy))->assertOk();
        $response->assertSee('Stratégie digitale, SEO &amp; ERP Laravel', false);
        $response->assertSee('Cameroun');
        $response->assertSee('<li>Suivi dispersé</li>', false);
        $response->assertSee('href="/services"', false);
        $response->assertSee('Ce que le dispositif a changé');
        $response->assertSee('<strong>complète</strong>', false);
        $response->assertSee('Audit terrain');
        $response->assertSee('Laravel 12');
        $response->assertSee('Capture de démonstration validée');
        $response->assertDontSee("<script>alert('xss')</script>", false);

        $report = app(\App\Services\ContentSeoAnalyzer::class)->analyzeCaseStudy($caseStudy);
        $this->assertGreaterThanOrEqual(1, $report['metrics']['internal_count']);
        $this->assertStringContainsString('mPDF', (string) ($caseStudy->jsonLd()['keywords'] ?? ''));
    }

    public function test_import_case_study_command_imports_markdown_sections_and_updates_record(): void
    {
        $slug = 'test-import-case-study-md';
        $tmpFile = tempnam(sys_get_temp_dir(), 'zayn_case_').'.md';

        $content = <<<'MD'
---json
{
  "title": "Étude test import Markdown",
  "slug": "test-import-case-study-md",
  "client_name": "Client Import Test",
  "industry": "Services B2B",
  "timeline": "2 mois",
  "role": "Refonte web & SEO",
  "location": "Douala, Cameroun",
  "category": "SEO & Acquisition",
  "summary": "Résumé synthétique de test pour la commande Artisan d’import d’étude de cas.",
  "key_steps": [
    {"title": "Cadrage initial", "detail": "Analyse des besoins métiers et SEO."}
  ],
  "deliverables": ["Site WordPress", "Audit SEO"],
  "tools": ["WordPress", "Google Analytics 4"],
  "metrics": [
    {"value": "1re", "suffix": "", "label": "Position test"}
  ],
  "cover_image": "/images/mockups/mixxit.webp",
  "gallery": [
    {"image": "/images/case-studies/ngk-hotel-apartment.webp", "caption": "Preuve galerie test", "alt": "Alt test"}
  ],
  "website_url": "https://example.com/",
  "focus_keyword": "client import test",
  "meta_title": "Client Import Test — Étude | Zayn LONDJI",
  "meta_description": "Étude de cas test validant la commande d’import Markdown avec sections structurées, étapes, stack et galerie."
}
---

<!-- section:challenge -->
Blocage initial décrit en **Markdown** pour [mes services](/services).

<!-- section:solution -->
Déploiement coordonné :

- Point A
- Point B

<!-- section:results -->
Amélioration mesurable de la visibilité organique.
MD;

        file_put_contents($tmpFile, $content);

        try {
            $this->artisan('zayn:import-case-study', ['path' => $tmpFile, '--publish' => true])
                ->assertSuccessful();

            $cs = CaseStudy::where('slug', $slug)->firstOrFail();
            $this->assertSame('Client Import Test', $cs->client_name);
            $this->assertSame('Refonte web & SEO', $cs->role);
            $this->assertSame('Douala, Cameroun', $cs->location);
            $this->assertStringContainsString('Blocage initial', (string) $cs->challenge);
            $this->assertStringContainsString('- Point A', (string) $cs->solution);
            $this->assertStringContainsString('Amélioration mesurable', (string) $cs->results);
            $this->assertCount(1, $cs->key_steps);
            $this->assertSame(['WordPress', 'Google Analytics 4'], $cs->tools);
            $this->assertCount(1, $cs->gallery);
            $this->assertNotNull($cs->published_at);

            $this->get(route('case-studies.show', $cs))
                ->assertOk()
                ->assertSee('Cadrage initial')
                ->assertSee('Preuve galerie test')
                ->assertSee('Google Analytics 4');
        } finally {
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    public function test_blog_renders_floating_share_preferred_sources_and_rss_feed(): void
    {
        $published = Post::create([
            'slug' => 'test-share-rss-published',
            'title' => 'Article test partage et RSS',
            'excerpt' => 'Un résumé clair pour vérifier le flux RSS et le partage.',
            'content_markdown' => "## Introduction\n\nContenu public de test.",
            'category' => 'SEO & Acquisition',
            'status' => 'published',
            'published_at' => now()->subHour(),
            'robots_noindex' => false,
        ]);

        Post::create([
            'slug' => 'test-share-rss-draft',
            'title' => 'Brouillon exclu du RSS',
            'content_markdown' => 'Ne doit jamais apparaître dans le flux RSS.',
            'category' => 'SEO & Acquisition',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $rssUrl = route('seo.rss');
        $preferredUrl = 'https://www.google.com/preferences/source?q=zaynlondji.com';

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee($preferredUrl, false)
            ->assertSee($rssUrl, false);

        $this->get(route('blog.show', $published))
            ->assertOk()
            ->assertSee('linkedin.com/sharing/share-offsite', false)
            ->assertSee('api.whatsapp.com/send', false)
            ->assertSee('x.com/intent/tweet', false)
            ->assertSee($preferredUrl, false)
            ->assertSee('window.print()', false)
            ->assertSee($rssUrl, false);

        $rss = $this->get($rssUrl)->assertOk();
        $this->assertStringContainsString('application/rss+xml', (string) $rss->headers->get('Content-Type'));
        $rss->assertSee('<rss version="2.0"', false)
            ->assertSee('Article test partage et RSS')
            ->assertDontSee('Brouillon exclu du RSS');
    }

    public function test_featured_case_study_is_not_duplicated_in_case_studies_grid(): void
    {
        $featured = CaseStudy::published()->where('is_featured', true)->first()
            ?? CaseStudy::published()->orderBy('sort_order')->firstOrFail();

        $featuredUrl = route('case-studies.show', $featured);

        $html = $this->get('/etudes-de-cas')
            ->assertOk()
            ->getContent();

        $parts = explode('id="portfolio-grid"', $html, 2);
        $this->assertCount(2, $parts);

        $this->assertStringContainsString($featuredUrl, $parts[0]);
        $this->assertStringNotContainsString($featuredUrl, $parts[1]);
    }
}
