<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('locale', 8)->default('fr');
            $table->string('template', 40)->default('executive');
            $table->boolean('is_master')->default(false);
            $table->string('photo_path', 255)->nullable();
            $table->json('basics');
            $table->json('sections');
            $table->json('design');

            // Ready for Phase 2 (ATS matcher & private share links)
            $table->text('ats_target_job')->nullable();
            $table->boolean('share_enabled')->default(false);
            $table->string('share_token', 80)->nullable()->unique();
            $table->string('share_password_hash', 255)->nullable();
            $table->timestamp('share_expires_at')->nullable();
            $table->unsignedInteger('share_views_count')->default(0);
            $table->unsignedInteger('share_downloads_count')->default(0);

            $table->timestamp('last_exported_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'updated_at']);
            $table->index(['user_id', 'is_master']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumes');
    }
};
