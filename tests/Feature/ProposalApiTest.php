<?php

namespace Tests\Feature;

use App\Models\CaseStudy;
use App\Models\Proposal;
use App\Models\ProposalBrick;
use App\Models\ProposalProof;
use App\Models\ProposalTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProposalApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_proposal_endpoints_enforce_auth_admin_and_token_scopes(): void
    {
        $this->getJson('/api/v1/proposal-templates')->assertUnauthorized();
        $this->getJson('/api/v1/proposal-bricks')->assertUnauthorized();
        $this->getJson('/api/v1/proposal-proofs')->assertUnauthorized();
        $this->getJson('/api/v1/proposals')->assertUnauthorized();
        $this->postJson('/api/v1/proposals', [])->assertUnauthorized();

        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        Sanctum::actingAs($member, ['content:read', 'content:write', 'content:publish', 'content:delete']);
        $this->getJson('/api/v1/proposals')->assertForbidden();
        $this->postJson('/api/v1/proposals', [])->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['posts:publish']);
        $this->getJson('/api/v1/proposals')->assertForbidden();
        $this->getJson('/api/v1/proposal-templates')->assertForbidden();
        $this->getJson('/api/v1/proposal-bricks')->assertForbidden();
        $this->getJson('/api/v1/proposal-proofs')->assertForbidden();
    }

    public function test_draft_only_token_can_build_update_and_duplicate_but_cannot_activate_publish_or_delete(): void
    {
        $brick = ProposalBrick::create([
            'slug' => 'api-test-brick-seo',
            'title' => 'SEO Local API Test',
            'category' => 'visibilite',
            'why_it_matters' => 'Capter la demande locale.',
            'deliverables' => ['Fiche Google Business', 'Mots-clés locaux'],
            'default_questions' => [
                ['question' => 'Avez-vous déjà une fiche Google ?', 'type' => 'yes_no_unsure'],
            ],
            'indicative_price_xaf' => 150000,
            'is_active' => true,
        ]);

        $proof = ProposalProof::create([
            'title' => 'Preuve SERP API Test',
            'category' => 'seo_serp',
            'result_label' => 'Top 3 local',
            'is_active' => true,
        ]);

        $caseStudy = CaseStudy::create([
            'slug' => 'cs-proposal-api-test',
            'title' => 'Étude liée proposition API',
            'client_name' => 'Client Lié',
            'industry' => 'Services',
            'category' => 'SEO & Acquisition',
            'summary' => 'Résumé étude liée.',
            'published_at' => now(),
        ]);

        $template = ProposalTemplate::create([
            'slug' => 'template-api-test',
            'name' => 'Modèle API Test',
            'sector_label' => 'Services B2B',
            'default_hero_title' => 'Plan stratégique API Test',
            'default_context' => 'Contexte pré-rempli depuis le modèle.',
            'default_goals' => ['Générer des demandes qualifiées'],
            'default_reframing' => [
                'title' => 'Recadrage test',
                'before_points' => ['Actions isolées'],
                'after_points' => ['Système cohérent'],
            ],
            'default_roadmap' => [
                ['phase' => 'Phase 1', 'title' => 'Audit', 'duration' => 'Semaine 1'],
            ],
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['content:read', 'content:write', 'media:upload']);

        // Library reads succeed
        $this->getJson('/api/v1/proposal-templates')
            ->assertOk()
            ->assertJsonFragment(['slug' => $template->slug]);
        $this->getJson('/api/v1/proposal-bricks?category=visibilite')
            ->assertOk()
            ->assertJsonFragment(['slug' => $brick->slug]);
        $this->getJson('/api/v1/proposal-proofs?category=seo_serp')
            ->assertOk()
            ->assertJsonFragment(['title' => $proof->title]);

        // Create proposal from template + bricks + proofs + case studies -> draft & inactive by default
        $createRes = $this->postJson('/api/v1/proposals', [
            'template_slug' => $template->slug,
            'client_name' => 'Jean Test',
            'company_name' => 'Atelier API',
            'client_whatsapp' => '+237 699 00 11 22',
            'brick_ids' => [$brick->id],
            'proof_ids' => [$proof->id],
            'case_study_ids' => [$caseStudy->id],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.title', 'Plan stratégique API Test')
            ->assertJsonPath('data.show_questions', true)
            ->assertJsonPath('has_access_code', false)
            ->assertJsonMissingPath('data.access_code_hash')
            ->assertJsonStructure([
                'public_url',
                'preview_url',
                'pdf_url',
                'admin_pdf_url',
                'admin_url',
                'whatsapp_send_url',
                'follow_up',
            ]);

        $slug = (string) $createRes->json('data.slug');
        $this->assertCount(1, $createRes->json('data.bricks'));
        $this->assertCount(1, $createRes->json('data.custom_proofs'));
        $this->assertCount(1, $createRes->json('data.questions'));
        $this->assertCount(1, $createRes->json('data.case_studies'));

        // Public link returns 410 while inactive
        $this->get('/proposition/'.$slug)->assertStatus(410);

        // Update draft succeeds
        $this->patchJson('/api/v1/proposals/'.$slug, [
            'hero_subtitle' => 'Sous-titre affiné en brouillon.',
        ])->assertOk()
            ->assertJsonPath('data.hero_subtitle', 'Sous-titre affiné en brouillon.');

        // Duplicate succeeds and stays draft + inactive
        $dupRes = $this->postJson('/api/v1/proposals/'.$slug.'/duplicate', [
            'client_name' => 'Marie Copie',
            'company_name' => 'Atelier Copie',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.client_name', 'Marie Copie')
            ->assertJsonMissingPath('data.access_code_hash');

        $this->assertCount(1, $dupRes->json('data.case_studies'));
        $this->assertCount(1, $dupRes->json('data.bricks'));

        // Activating / publishing / deleting forbidden with draft-only token
        $this->patchJson('/api/v1/proposals/'.$slug, ['is_active' => true])->assertForbidden();
        $this->patchJson('/api/v1/proposals/'.$slug, ['status' => 'ready'])->assertForbidden();
        $this->patchJson('/api/v1/proposals/'.$slug, ['status' => 'sent'])->assertForbidden();
        $this->deleteJson('/api/v1/proposals/'.$slug)->assertForbidden();
    }

    public function test_full_token_can_activate_protect_with_access_code_and_soft_delete_proposal(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        Sanctum::actingAs($admin, ['content:read', 'content:write', 'content:publish', 'content:delete']);

        $res = $this->postJson('/api/v1/proposals', [
            'client_name' => 'Pauline Dirigeante',
            'company_name' => 'Maison API',
            'title' => 'Refonte digitale et acquisition',
            'access_code' => 'SECRET42',
            'is_active' => false,
        ])->assertCreated()
            ->assertJsonPath('has_access_code', true)
            ->assertJsonMissingPath('data.access_code_hash');

        $slug = (string) $res->json('data.slug');
        $proposal = Proposal::where('slug', $slug)->firstOrFail();
        $this->assertTrue(Hash::check('SECRET42', (string) $proposal->access_code_hash));

        // Activate & mark sent
        $this->patchJson('/api/v1/proposals/'.$slug, [
            'is_active' => true,
            'status' => 'sent',
        ])->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.status', 'sent')
            ->assertJsonMissingPath('data.access_code_hash');

        $this->assertNotNull($proposal->fresh()->sent_at);

        // Public URL now returns 200 (locked screen because access_code is set)
        $this->get('/proposition/'.$slug)->assertOk();

        // Clear access code
        $this->patchJson('/api/v1/proposals/'.$slug, [
            'clear_access_code' => true,
        ])->assertOk()
            ->assertJsonPath('has_access_code', false)
            ->assertJsonMissingPath('data.access_code_hash');
        $this->assertNull($proposal->fresh()->access_code_hash);

        // Index filter works
        $this->getJson('/api/v1/proposals?status=sent&is_active=1&search=Maison')
            ->assertOk()
            ->assertJsonFragment(['slug' => $slug]);

        // Soft delete
        $this->deleteJson('/api/v1/proposals/'.$slug)->assertOk();
        $this->assertSoftDeleted('proposals', ['slug' => $slug]);
    }
}
