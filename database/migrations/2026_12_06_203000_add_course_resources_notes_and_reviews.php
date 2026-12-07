<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->longText('course_notes_markdown')->nullable()->after('description');
            $table->json('resources')->nullable()->after('highlights');
        });

        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->text('personal_notes')->nullable()->after('completed_at');
        });

        Schema::create('course_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->text('comment');
            $table->boolean('is_approved')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_reviews');

        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropColumn('personal_notes');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['course_notes_markdown', 'resources']);
        });
    }
};
