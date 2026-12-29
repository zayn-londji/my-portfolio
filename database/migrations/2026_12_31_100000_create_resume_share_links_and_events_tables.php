<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resume_share_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained('resumes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('label', 160);
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_company', 160)->nullable();
            $table->string('recipient_email', 160)->nullable();
            $table->text('welcome_note')->nullable();
            $table->boolean('allow_download')->default(true);
            $table->boolean('include_cover_letter')->default(false);
            $table->boolean('show_portfolio_bridge')->default(true);
            $table->boolean('notify_on_open')->default(false);
            $table->string('password_hash')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable()->index();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->unsignedInteger('site_visits_count')->default(0);
            $table->timestamp('first_opened_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
        });

        Schema::create('resume_share_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('share_link_id')->constrained('resume_share_links')->cascadeOnDelete();
            $table->foreignId('resume_id')->constrained('resumes')->cascadeOnDelete();
            $table->string('visitor_key', 64)->index();
            $table->string('event_type', 40)->index();
            $table->string('path', 255)->nullable();
            $table->string('page_title', 180)->nullable();
            $table->string('referrer', 255)->nullable();
            $table->string('device_type', 24)->nullable();
            $table->string('browser', 40)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['share_link_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resume_share_events');
        Schema::dropIfExists('resume_share_links');
    }
};
