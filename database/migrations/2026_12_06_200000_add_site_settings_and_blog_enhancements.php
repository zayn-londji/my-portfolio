<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->longText('value')->nullable();
            $table->string('group', 40)->default('general');
            $table->timestamps();
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->string('cover_image_alt')->nullable()->after('cover_image');
            $table->boolean('is_featured')->default(false)->after('is_premium');
            $table->unsignedTinyInteger('preview_paragraphs')->default(2)->after('is_featured');
            $table->string('focus_keyword', 140)->nullable()->after('meta_description');
            $table->json('seo_keywords')->nullable()->after('focus_keyword');
            $table->string('canonical_url')->nullable()->after('seo_keywords');
            $table->string('og_image')->nullable()->after('canonical_url');
            $table->boolean('robots_noindex')->default(false)->after('og_image');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn([
                'cover_image_alt',
                'is_featured',
                'preview_paragraphs',
                'focus_keyword',
                'seo_keywords',
                'canonical_url',
                'og_image',
                'robots_noindex',
            ]);
        });

        Schema::dropIfExists('site_settings');
    }
};
