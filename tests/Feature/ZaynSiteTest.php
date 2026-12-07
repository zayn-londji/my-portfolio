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
    }
}
