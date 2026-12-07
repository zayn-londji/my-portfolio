<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_studies', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('client_name');
            $table->string('industry');
            $table->string('timeline')->nullable();
            $table->string('category');
            $table->text('summary');
            $table->longText('challenge')->nullable();
            $table->longText('solution')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('metrics')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('video_url')->nullable();
            $table->string('website_url')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('content_markdown');
            $table->string('category')->default('Stratégie');
            $table->json('tags')->nullable();
            $table->string('cover_image')->nullable();
            $table->unsignedSmallInteger('reading_time_minutes')->default(5);
            $table->boolean('is_premium')->default(false);
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('currency', 8)->default('EUR');
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('status', 20)->default('published');
            $table->string('published_via', 30)->default('manual');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->longText('description');
            $table->string('level')->default('Intermédiaire');
            $table->string('duration_label')->nullable();
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('currency', 8)->default('EUR');
            $table->string('cover_image')->nullable();
            $table->string('promo_video_url')->nullable();
            $table->json('highlights')->nullable();
            $table->json('modules')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('organization')->nullable();
            $table->string('service_pillar')->nullable();
            $table->string('budget_range')->nullable();
            $table->text('message');
            $table->string('status', 20)->default('new');
            $table->timestamps();
        });

        Schema::create('user_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('accessable_type', 20); // post | course
            $table->unsignedBigInteger('accessable_id');
            $table->timestamp('granted_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'accessable_type', 'accessable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_accesses');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('case_studies');
    }
};
