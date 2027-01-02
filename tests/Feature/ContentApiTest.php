<?php

namespace Tests\Feature;

use App\Models\CaseStudy;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\Post;
use App\Models\User;
use App\Services\MediaLibraryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContentApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Storage::disk('public')->deleteDirectory('media-api-test');
        parent::tearDown();
    }

    public function test_endpoints_require_authentication_and_admin_role(): void
    {
        $this->getJson('/api/v1/media')->assertUnauthorized();
        $this->postJson('/api/v1/media', [])->assertUnauthorized();
        $this->getJson('/api/v1/case-studies')->assertUnauthorized();
        $this->postJson('/api/v1/case-studies', [])->assertUnauthorized();
        $this->getJson('/api/v1/courses')->assertUnauthorized();
        $this->postJson('/api/v1/courses', [])->assertUnauthorized();

        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        Sanctum::actingAs($member, [
            'posts:publish',
            'content:read',
            'content:write',
            'content:publish',
            'content:delete',
            'media:upload',
        ]);

        $this->getJson('/api/v1/media')->assertForbidden();
        $this->getJson('/api/v1/case-studies')->assertForbidden();
        $this->getJson('/api/v1/courses')->assertForbidden();
        $this->postJson('/api/v1/case-studies', [])->assertForbidden();
        $this->postJson('/api/v1/courses', [])->assertForbidden();
    }

    public function test_legacy_posts_publish_token_stays_scoped_to_posts(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['posts:publish']);

        $this->getJson('/api/v1/posts')->assertOk();
        $this->getJson('/api/v1/case-studies')->assertForbidden();
        $this->getJson('/api/v1/courses')->assertForbidden();
        $this->getJson('/api/v1/media')->assertForbidden();
    }

    public function test_draft_only_token_allows_drafts_and_media_upload_but_blocks_publish_and_delete(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['content:read', 'content:write', 'media:upload']);

        // Media upload succeeds
        $png = UploadedFile::fake()->image('draft-cover.png', 640, 360);
        $uploadRes = $this->post('/api/v1/media', [
            'file' => $png,
            'directory' => 'media-api-test',
            'optimize_webp' => true,
        ], ['Accept' => 'application/json'])->assertCreated();

        $mediaId = $uploadRes->json('data.id');
        $this->deleteJson('/api/v1/media/'.$mediaId)->assertForbidden();

        // Post draft succeeds, publish & delete forbidden
        $postRes = $this->postJson('/api/v1/posts', [
            'title' => 'Article Brouillon Scope',
            'content_markdown' => '## Contenu\n\nParagraphe brouillon.',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft');

        $postSlug = $postRes->json('data.slug');
        $this->patchJson('/api/v1/posts/'.$postSlug, ['status' => 'published'])->assertForbidden();
        $this->deleteJson('/api/v1/posts/'.$postSlug)->assertForbidden();

        // Case study draft succeeds, publish & delete forbidden
        $csRes = $this->postJson('/api/v1/case-studies', [
            'title' => 'Réalisation Brouillon Scope',
            'client_name' => 'Client Scope',
            'industry' => 'Tech',
            'category' => 'IA & Automatisation',
            'summary' => 'Résumé test scope.',
        ])->assertCreated()
            ->assertJsonPath('data.published_at', null);

        $csSlug = $csRes->json('data.slug');
        $this->patchJson('/api/v1/case-studies/'.$csSlug, ['publish' => true])->assertForbidden();
        $this->deleteJson('/api/v1/case-studies/'.$csSlug)->assertForbidden();

        // Course draft succeeds, publish & delete forbidden
        $courseRes = $this->postJson('/api/v1/courses', [
            'title' => 'Formation Brouillon Scope',
            'description' => 'Description test scope.',
        ])->assertCreated()
            ->assertJsonPath('data.is_published', false);

        $courseSlug = $courseRes->json('data.slug');
        $this->patchJson('/api/v1/courses/'.$courseSlug, ['is_published' => true])->assertForbidden();
        $this->deleteJson('/api/v1/courses/'.$courseSlug)->assertForbidden();
    }

    public function test_media_api_converts_png_to_webp_blocks_malicious_files_and_protects_public_assets(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['content:read', 'media:upload', 'content:delete']);

        $png = UploadedFile::fake()->image('hero-visuel.png', 800, 450);
        $res = $this->post('/api/v1/media', [
            'file' => $png,
            'directory' => 'media-api-test',
            'optimize_webp' => '1',
        ], ['Accept' => 'application/json'])->assertCreated();

        $storagePath = (string) $res->json('storage_path');
        $relativeUrl = (string) $res->json('relative_url');
        $mediaId = (string) $res->json('data.id');

        if (function_exists('imagewebp')) {
            $this->assertStringEndsWith('.webp', $storagePath);
        }
        $this->assertStringStartsWith('/storage/', $relativeUrl);
        $this->assertTrue(Storage::disk('public')->exists($storagePath));
        $this->assertNotEmpty($res->json('public_url'));
        $this->assertNotEmpty($res->json('markdown'));

        $this->getJson('/api/v1/media?source=storage&search=hero-visuel')
            ->assertOk()
            ->assertJsonFragment(['path' => $storagePath]);

        // Malicious SVG rejected
        $badSvg = UploadedFile::fake()->createWithContent(
            'evil.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );
        $this->post('/api/v1/media', [
            'file' => $badSvg,
            'directory' => 'media-api-test',
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        // PHP file rejected
        $badPhp = UploadedFile::fake()->createWithContent('shell.php', '<?php phpinfo();');
        $this->post('/api/v1/media', [
            'file' => $badPhp,
            'directory' => 'media-api-test',
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        // Static public asset protected from deletion
        $staticAsset = app(MediaLibraryService::class)->listAll(type: 'svg', source: 'public_assets')['items'][0];
        $this->deleteJson('/api/v1/media/'.$staticAsset['id'])->assertForbidden();

        // Uploaded storage file can be deleted
        $this->deleteJson('/api/v1/media/'.$mediaId)->assertOk();
        $this->assertFalse(Storage::disk('public')->exists($storagePath));
    }

    public function test_posts_api_supports_full_studio_fields_draft_by_default_and_draft_reading(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['posts:publish', 'content:read', 'content:write', 'content:publish', 'content:delete']);

        $course = Course::create([
            'slug' => 'course-linked-to-post-api',
            'title' => 'Formation Liée API',
            'description' => 'Description de la formation liée.',
            'is_published' => true,
        ]);

        $res = $this->postJson('/api/v1/posts', [
            'title' => 'Micro-dossier API Complet',
            'subtitle' => 'Du brouillon local au paywall prêt à vendre.',
            'content_markdown' => "Intro gratuite.\n\nDeuxième paragraphe.\n\n## Suite premium\n\nContenu complet avec [mes services](/services).",
            'category' => 'IA & Automatisation',
            'tags' => ['API', 'MCP'],
            'is_premium' => true,
            'price_cents' => 200,
            'price_xaf' => 1500,
            'preview_paragraphs' => 2,
            'paywall_title' => 'Débloquer le dossier',
            'paywall_benefits' => ['Schéma complet', 'Code prêt à l’emploi'],
            'key_takeaways' => ['Brouillon par défaut', 'Validation stricte'],
            'faq_items' => [
                ['question' => 'Comment publier ?', 'answer' => 'Passez status à published.'],
            ],
            'related_course_id' => $course->id,
            'cta_title' => 'Besoin d’un accompagnement ?',
            'cta_description' => 'Discutons de votre système.',
            'cta_button_label' => 'Réserver un échange',
            'cta_button_url' => 'https://zaynlondji.com/contact',
            'focus_keyword' => 'micro-dossier api',
            'meta_description' => 'Découvrez comment piloter vos articles premium via Sanctum et MCP.',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.is_premium', true)
            ->assertJsonPath('data.price_cents', 200)
            ->assertJsonPath('data.price_xaf', 1500)
            ->assertJsonPath('data.key_takeaways.0', 'Brouillon par défaut')
            ->assertJsonPath('data.paywall_benefits.0', 'Schéma complet')
            ->assertJsonStructure(['url', 'admin_url', 'seo_summary' => ['score', 'grade', 'issues']]);

        $slug = (string) $res->json('data.slug');

        $this->getJson('/api/v1/posts?status=draft')
            ->assertOk()
            ->assertJsonFragment(['slug' => $slug]);

        $this->getJson('/api/v1/posts/'.$slug)->assertNotFound();
        $this->getJson('/api/v1/posts/'.$slug.'?include_drafts=1')
            ->assertOk()
            ->assertJsonPath('data.slug', $slug)
            ->assertJsonPath('data.related_course_id', $course->id);

        $this->deleteJson('/api/v1/posts/'.$slug)->assertOk();
        $this->assertSoftDeleted('posts', ['slug' => $slug]);
    }

    public function test_case_studies_api_full_crud_publish_unpublish_and_soft_delete(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['content:read', 'content:write', 'content:publish', 'content:delete']);

        $res = $this->postJson('/api/v1/case-studies', [
            'title' => 'Système API & MCP pour Zayn',
            'client_name' => 'Atelier API Test',
            'industry' => 'Digital & IA',
            'category' => 'IA & Automatisation',
            'summary' => 'Mise en place d’une API Sanctum et d’un connecteur MCP.',
            'challenge' => 'Trop de copier-coller manuel vers Filament.',
            'solution' => 'API REST v1 reliée à [mes services](/services).',
            'results' => 'Publication centralisée en quelques secondes.',
            'key_steps' => [
                ['title' => 'Conception API', 'detail' => 'Scopes Sanctum granulaires.'],
            ],
            'deliverables' => ['API Laravel', 'Serveur MCP'],
            'tools' => ['Laravel 13', 'Sanctum', 'MCP'],
            'metrics' => [
                ['value' => '4', 'suffix' => ' modules', 'label' => 'Connectés'],
            ],
            'cover_image' => '/images/mockups/drilcon-group.webp',
            'gallery' => [
                ['image' => '/images/mockups/mixxit.webp', 'caption' => 'Vue d’ensemble', 'alt' => 'Aperçu'],
            ],
            'focus_keyword' => 'api mcp laravel',
        ])->assertCreated()
            ->assertJsonPath('data.published_at', null)
            ->assertJsonStructure(['url', 'admin_url', 'seo_summary' => ['score', 'grade']]);

        $slug = (string) $res->json('data.slug');

        $this->getJson('/api/v1/case-studies?status=draft&search=Atelier')
            ->assertOk()
            ->assertJsonFragment(['slug' => $slug]);

        $this->getJson('/api/v1/case-studies/'.$slug)
            ->assertOk()
            ->assertJsonPath('data.client_name', 'Atelier API Test');

        // Publish
        $this->patchJson('/api/v1/case-studies/'.$slug, ['publish' => true])
            ->assertOk();
        $cs = CaseStudy::where('slug', $slug)->firstOrFail();
        $this->assertNotNull($cs->published_at);

        // Unpublish
        $this->patchJson('/api/v1/case-studies/'.$slug, ['publish' => false])
            ->assertOk();
        $this->assertNull($cs->fresh()->published_at);

        // Soft delete
        $this->deleteJson('/api/v1/case-studies/'.$slug)->assertOk();
        $this->assertSoftDeleted('case_studies', ['slug' => $slug]);
    }

    public function test_courses_and_lessons_api_full_lifecycle_reorder_and_cross_course_isolation(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['content:read', 'content:write', 'content:publish', 'content:delete']);

        $otherCourse = Course::create([
            'slug' => 'other-course-isolation',
            'title' => 'Autre Formation',
            'description' => 'Formation de contrôle.',
            'is_published' => false,
        ]);
        $foreignLesson = CourseLesson::create([
            'course_id' => $otherCourse->id,
            'module_title' => 'Module X',
            'title' => 'Leçon étrangère',
            'slug' => 'lecon-etrangere',
            'sort_order' => 1,
        ]);

        // Create course in draft with inline lessons
        $res = $this->postJson('/api/v1/courses', [
            'title' => 'Maîtriser les serveurs MCP',
            'subtitle' => 'De Laravel au connecteur Antigravity.',
            'description' => 'Programme complet pour connecter vos outils IA à votre site.',
            'level' => 'Intermédiaire',
            'duration_label' => '3h00 · 6 leçons',
            'price_cents' => 4900,
            'price_xaf' => 30000,
            'highlights' => ['API Sanctum sécurisée', 'Serveur MCP stdio'],
            'lessons' => [
                [
                    'module_title' => 'Module 1 — Architecture',
                    'title' => 'Pourquoi combiner API REST et MCP',
                    'duration_minutes' => 15,
                    'is_free_preview' => true,
                    'content_markdown' => 'Notes de cours 1.',
                ],
                [
                    'module_title' => 'Module 1 — Architecture',
                    'title' => 'Concevoir les scopes Sanctum',
                    'duration_minutes' => 20,
                    'content_markdown' => 'Notes de cours 2.',
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.is_published', false)
            ->assertJsonCount(2, 'data.lessons');

        $courseSlug = (string) $res->json('data.slug');
        $lesson1Id = (int) $res->json('data.lessons.0.id');
        $lesson2Id = (int) $res->json('data.lessons.1.id');

        // Add third lesson
        $lesson3Res = $this->postJson('/api/v1/courses/'.$courseSlug.'/lessons', [
            'module_title' => 'Module 2 — Connecteur',
            'title' => 'Brancher MCP dans Antigravity',
            'duration_minutes' => 25,
        ])->assertCreated()
            ->assertJsonPath('data.sort_order', 3);
        $lesson3Id = (int) $lesson3Res->json('data.id');

        // Cross-course isolation: cannot view/update/delete foreign lesson
        $this->getJson('/api/v1/courses/'.$courseSlug.'/lessons/'.$foreignLesson->id)->assertNotFound();
        $this->patchJson('/api/v1/courses/'.$courseSlug.'/lessons/'.$foreignLesson->id, ['title' => 'Piraté'])->assertNotFound();
        $this->deleteJson('/api/v1/courses/'.$courseSlug.'/lessons/'.$foreignLesson->id)->assertNotFound();

        // Reorder rejects foreign ID
        $this->postJson('/api/v1/courses/'.$courseSlug.'/lessons/reorder', [
            'lesson_ids' => [$lesson1Id, $foreignLesson->id],
        ])->assertUnprocessable();

        // Valid reorder works
        $reorderRes = $this->postJson('/api/v1/courses/'.$courseSlug.'/lessons/reorder', [
            'lesson_ids' => [$lesson3Id, $lesson1Id, $lesson2Id],
        ])->assertOk();
        $this->assertSame($lesson3Id, (int) $reorderRes->json('data.0.id'));
        $this->assertSame(1, (int) $reorderRes->json('data.0.sort_order'));

        // Update lesson
        $this->patchJson('/api/v1/courses/'.$courseSlug.'/lessons/'.$lesson1Id, [
            'is_free_preview' => false,
            'duration_minutes' => 18,
        ])->assertOk()
            ->assertJsonPath('data.duration_minutes', 18)
            ->assertJsonPath('data.is_free_preview', false);

        // Delete lesson
        $this->deleteJson('/api/v1/courses/'.$courseSlug.'/lessons/'.$lesson2Id)->assertOk();
        $this->assertDatabaseMissing('course_lessons', ['id' => $lesson2Id]);

        // Publish & soft-delete course
        $this->patchJson('/api/v1/courses/'.$courseSlug, ['is_published' => true])
            ->assertOk()
            ->assertJsonPath('data.is_published', true);

        $this->deleteJson('/api/v1/courses/'.$courseSlug)->assertOk();
        $this->assertSoftDeleted('courses', ['slug' => $courseSlug]);
    }

    public function test_api_token_command_supports_draft_only_and_readonly_modes(): void
    {
        User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->artisan('zayn:api-token', ['name' => 'test-draft-agent', '--draft-only' => true])
            ->assertSuccessful();

        $draftToken = \Laravel\Sanctum\PersonalAccessToken::query()
            ->where('name', 'test-draft-agent')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(['content:read', 'content:write', 'media:upload'], $draftToken->abilities);

        $this->artisan('zayn:api-token', ['name' => 'test-readonly-agent', '--readonly' => true])
            ->assertSuccessful();

        $readonlyToken = \Laravel\Sanctum\PersonalAccessToken::query()
            ->where('name', 'test-readonly-agent')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(['content:read'], $readonlyToken->abilities);

        // --revoke-existing removes old token with same name before creating the new one
        $this->artisan('zayn:api-token', [
            'name' => 'test-draft-agent',
            '--draft-only' => true,
            '--revoke-existing' => true,
        ])->assertSuccessful();
        $this->assertSame(
            1,
            \Laravel\Sanctum\PersonalAccessToken::query()->where('name', 'test-draft-agent')->count()
        );

        $this->artisan('zayn:api-token', ['name' => 'test-conflict', '--readonly' => true, '--draft-only' => true])
            ->assertFailed();
    }
}
