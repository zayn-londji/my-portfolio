<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_404_logs')) {
            Schema::create('seo_404_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('path', 255)->unique();
                $table->string('referer', 500)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->unsignedBigInteger('hits')->default(1);
                $table->string('redirected_to', 255)->nullable();
                $table->timestamp('last_hit_at')->nullable();
                $table->timestamps();

                $table->index('hits');
                $table->index('last_hit_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_404_logs');
    }
};
