<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('cv_studio_enabled')->default(false)->after('is_admin');
            $table->unsignedSmallInteger('cv_studio_max_resumes')->nullable()->default(5)->after('cv_studio_enabled');
            $table->timestamp('cv_studio_expires_at')->nullable()->after('cv_studio_max_resumes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'cv_studio_enabled',
                'cv_studio_max_resumes',
                'cv_studio_expires_at',
            ]);
        });
    }
};
