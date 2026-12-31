<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposal_bricks', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 180);
            $table->string('category', 40)->default('fondations')->index();
            $table->string('badge_label', 60)->nullable();
            $table->string('typical_duration', 80)->nullable();
            $table->text('why_it_matters');
            $table->json('deliverables')->nullable();
            $table->text('client_impact')->nullable();
            $table->unsignedBigInteger('indicative_price_xaf')->nullable();
            $table->unsignedInteger('indicative_price_eur')->nullable();
            $table->json('default_questions')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('proposal_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 180);
            $table->string('sector_label', 120);
            $table->text('description')->nullable();
            $table->string('default_hero_title', 255)->nullable();
            $table->string('default_hero_subtitle', 255)->nullable();
            $table->text('default_intro_message')->nullable();
            $table->text('default_context')->nullable();
            $table->json('default_goals')->nullable();
            $table->json('default_reframing')->nullable();
            $table->json('default_brick_ids')->nullable();
            $table->json('default_roadmap')->nullable();
            $table->json('default_case_study_ids')->nullable();
            $table->json('default_questions')->nullable();
            $table->json('default_budget_options')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('proposals', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug', 140)->unique();
            $table->foreignId('template_id')->nullable()->constrained('proposal_templates')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('draft')->index();

            // Client & accroche
            $table->string('client_name', 160);
            $table->string('company_name', 160)->nullable();
            $table->string('sector', 120)->nullable();
            $table->string('client_whatsapp', 40)->nullable();
            $table->string('title', 255);
            $table->string('hero_subtitle', 300)->nullable();
            $table->text('intro_message')->nullable();
            $table->json('key_highlights')->nullable();
            $table->text('understood_context')->nullable();
            $table->json('understood_goals')->nullable();

            // Recadrage pédagogique Avant / Après
            $table->boolean('show_reframing')->default(true);
            $table->string('reframing_title', 255)->nullable();
            $table->string('reframing_before_title', 180)->nullable();
            $table->json('reframing_before_points')->nullable();
            $table->string('reframing_after_title', 180)->nullable();
            $table->json('reframing_after_points')->nullable();
            $table->text('reframing_takeaway')->nullable();
            $table->string('reframing_image', 255)->nullable();

            // Briques combinables (snapshot éditable)
            $table->json('bricks')->nullable();

            // Feuille de route
            $table->boolean('show_roadmap')->default(true);
            $table->string('roadmap_title', 255)->nullable();
            $table->json('roadmap_phases')->nullable();

            // Preuves & cas pratiques sur mesure
            $table->json('custom_proofs')->nullable();

            // Questions de cadrage / Prérequis
            $table->boolean('show_questions')->default(true);
            $table->string('questions_title', 255)->nullable();
            $table->text('questions_intro')->nullable();
            $table->json('questions')->nullable();

            // Budget / Options indicatives
            $table->boolean('show_budget')->default(false);
            $table->string('budget_title', 255)->nullable();
            $table->text('budget_disclaimer')->nullable();
            $table->string('currency', 10)->default('XAF');
            $table->json('budget_options')->nullable();

            // CTA & Pont WhatsApp
            $table->string('whatsapp_number_override', 40)->nullable();
            $table->string('whatsapp_cta_label', 120)->nullable();
            $table->text('whatsapp_prefill_message')->nullable();
            $table->string('booking_url_override', 255)->nullable();

            // Partage & Suivi
            $table->boolean('is_active')->default(true)->index();
            $table->string('access_code_hash', 255)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('unique_views_count')->default(0);
            $table->unsignedInteger('whatsapp_clicks_count')->default(0);
            $table->timestamp('first_opened_at')->nullable();
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('case_study_proposal', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposals')->cascadeOnDelete();
            $table->foreignId('case_study_id')->constrained('case_studies')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('relevance_note', 255)->nullable();
            $table->timestamps();

            $table->unique(['proposal_id', 'case_study_id']);
        });

        Schema::create('proposal_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposals')->cascadeOnDelete();
            $table->string('respondent_name', 160)->nullable();
            $table->string('selected_budget_option', 180)->nullable();
            $table->json('answers');
            $table->text('free_comment')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('proposal_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposals')->cascadeOnDelete();
            $table->string('visitor_key', 64)->index();
            $table->string('event_type', 40)->index();
            $table->string('device_type', 20)->nullable();
            $table->string('browser', 40)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_events');
        Schema::dropIfExists('proposal_responses');
        Schema::dropIfExists('case_study_proposal');
        Schema::dropIfExists('proposals');
        Schema::dropIfExists('proposal_templates');
        Schema::dropIfExists('proposal_bricks');
    }
};
