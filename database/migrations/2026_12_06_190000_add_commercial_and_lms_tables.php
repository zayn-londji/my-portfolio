<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('role', 30)->default('member')->after('is_admin');
            $table->string('phone', 40)->nullable()->after('role');
            $table->string('country', 80)->nullable()->after('phone');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedInteger('price_xaf')->default(0)->after('price_cents');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->unsignedInteger('price_xaf')->default(0)->after('price_cents');
        });

        Schema::create('course_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('module_title');
            $table->string('title');
            $table->string('slug');
            $table->string('video_url')->nullable();
            $table->longText('content_markdown')->nullable();
            $table->json('resources')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(0);
            $table->boolean('is_free_preview')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['course_id', 'slug']);
        });

        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_lesson_id')->constrained('course_lessons')->cascadeOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'course_lesson_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('orderable_type', 20); // course | post
            $table->unsignedBigInteger('orderable_id');
            $table->unsignedInteger('amount')->default(0); // centimes for EUR, whole integer for XAF
            $table->string('currency', 8)->default('EUR'); // EUR | XAF
            $table->string('gateway', 30)->default('manual'); // paypal | stripe | mobile_money | manual
            $table->string('gateway_reference')->nullable();
            $table->string('status', 20)->default('pending'); // pending | paid | failed | refunded | cancelled
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['orderable_type', 'orderable_id']);
            $table->index('status');
        });

        Schema::table('user_accesses', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->after('accessable_id')->constrained('orders')->nullOnDelete();
            $table->string('source', 30)->default('manual')->after('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('user_accesses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id');
            $table->dropColumn('source');
        });

        Schema::dropIfExists('orders');
        Schema::dropIfExists('lesson_progress');
        Schema::dropIfExists('course_lessons');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('price_xaf');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('price_xaf');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'role', 'phone', 'country']);
        });
    }
};
