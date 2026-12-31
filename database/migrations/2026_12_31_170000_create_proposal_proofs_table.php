<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposal_proofs', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('category', 40)->default('seo_serp')->index();
            $table->string('result_label', 140)->nullable();
            $table->text('context')->nullable();
            $table->string('image', 255)->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('video_path', 255)->nullable();
            $table->string('media_aspect', 16)->default('auto');
            $table->string('external_url', 500)->nullable();
            $table->string('caption', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_proofs');
    }
};
