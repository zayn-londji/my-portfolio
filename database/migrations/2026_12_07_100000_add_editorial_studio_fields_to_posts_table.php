<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (! Schema::hasColumn('posts', 'subtitle')) {
                $table->string('subtitle')->nullable()->after('title');
            }
            if (! Schema::hasColumn('posts', 'cover_image_caption')) {
                $table->string('cover_image_caption')->nullable()->after('cover_image_alt');
            }
            if (! Schema::hasColumn('posts', 'video_embed_url')) {
                $table->string('video_embed_url', 500)->nullable()->after('cover_image_caption');
            }
            if (! Schema::hasColumn('posts', 'show_toc')) {
                $table->boolean('show_toc')->default(true)->after('reading_time_minutes');
            }
            if (! Schema::hasColumn('posts', 'key_takeaways')) {
                $table->json('key_takeaways')->nullable()->after('show_toc');
            }
            if (! Schema::hasColumn('posts', 'faq_items')) {
                $table->json('faq_items')->nullable()->after('key_takeaways');
            }
            if (! Schema::hasColumn('posts', 'related_course_id')) {
                $table->foreignId('related_course_id')->nullable()->after('faq_items')->constrained('courses')->nullOnDelete();
            }
            if (! Schema::hasColumn('posts', 'cta_title')) {
                $table->string('cta_title')->nullable()->after('related_course_id');
            }
            if (! Schema::hasColumn('posts', 'cta_description')) {
                $table->text('cta_description')->nullable()->after('cta_title');
            }
            if (! Schema::hasColumn('posts', 'cta_button_label')) {
                $table->string('cta_button_label', 120)->nullable()->after('cta_description');
            }
            if (! Schema::hasColumn('posts', 'cta_button_url')) {
                $table->string('cta_button_url', 500)->nullable()->after('cta_button_label');
            }
            if (! Schema::hasColumn('posts', 'paywall_title')) {
                $table->string('paywall_title')->nullable()->after('preview_paragraphs');
            }
            if (! Schema::hasColumn('posts', 'paywall_benefits')) {
                $table->json('paywall_benefits')->nullable()->after('paywall_title');
            }
            if (! Schema::hasColumn('posts', 'schema_type')) {
                $table->string('schema_type', 30)->default('BlogPosting')->after('robots_noindex');
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'related_course_id')) {
                $table->dropConstrainedForeignId('related_course_id');
            }

            $cols = [
                'subtitle', 'cover_image_caption', 'video_embed_url', 'show_toc',
                'key_takeaways', 'faq_items', 'cta_title', 'cta_description',
                'cta_button_label', 'cta_button_url', 'paywall_title',
                'paywall_benefits', 'schema_type',
            ];

            foreach ($cols as $col) {
                if (Schema::hasColumn('posts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
