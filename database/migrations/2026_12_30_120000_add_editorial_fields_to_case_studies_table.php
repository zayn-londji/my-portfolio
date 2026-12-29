<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('case_studies', function (Blueprint $table) {
            $table->string('role', 180)->nullable()->after('timeline');
            $table->string('location', 120)->nullable()->after('role');
            $table->longText('results')->nullable()->after('solution');
            $table->json('tools')->nullable()->after('deliverables');
            $table->json('key_steps')->nullable()->after('results');
            $table->json('gallery')->nullable()->after('cover_image');
        });
    }

    public function down(): void
    {
        Schema::table('case_studies', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'location',
                'results',
                'tools',
                'key_steps',
                'gallery',
            ]);
        });
    }
};
