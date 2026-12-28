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
}
