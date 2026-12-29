<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resumes', function (Blueprint $table): void {
            $table->boolean('share_allow_download')->default(true)->after('share_enabled');
        });

        Schema::create('resume_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained('resumes')->cascadeOnDelete();
            $table->string('label', 140);
            $table->string('template', 40);
            $table->string('locale', 8)->default('fr');
            $table->json('basics');
            $table->json('sections');
            $table->json('design');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['resume_id', 'created_at']);
        });

        Schema::create('resume_cover_letters', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('resume_id')->constrained('resumes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('recipient_name', 140)->nullable();
            $table->string('recipient_role', 140)->nullable();
            $table->string('recipient_company', 160)->nullable();
            $table->string('recipient_address', 255)->nullable();
            $table->string('location_date', 120)->nullable();
            $table->string('subject', 220)->nullable();
            $table->string('salutation', 120)->nullable();
            $table->text('body');
            $table->string('closing', 220)->nullable();
            $table->string('signature_name', 140)->nullable();
            $table->boolean('inherit_resume_design')->default(true);
            $table->timestamps();

            $table->index(['resume_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resume_cover_letters');
        Schema::dropIfExists('resume_snapshots');

        Schema::table('resumes', function (Blueprint $table): void {
            $table->dropColumn('share_allow_download');
        });
    }
};
