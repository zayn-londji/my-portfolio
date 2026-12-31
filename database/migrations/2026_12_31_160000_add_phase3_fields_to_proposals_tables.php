<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table): void {
            $table->string('client_email', 160)->nullable()->after('client_whatsapp');
            $table->string('intro_media_url', 500)->nullable()->after('intro_message');
            $table->string('intro_media_path', 255)->nullable()->after('intro_media_url');
            $table->string('intro_media_label', 160)->nullable()->after('intro_media_path');
            $table->boolean('allow_brick_selection')->default(false)->after('bricks');
            $table->foreignId('converted_inquiry_id')->nullable()->after('sent_at')->constrained('inquiries')->nullOnDelete();
            $table->timestamp('converted_at')->nullable()->after('converted_inquiry_id');
        });

        Schema::table('proposal_responses', function (Blueprint $table): void {
            $table->json('selected_bricks')->nullable()->after('selected_budget_option');
        });
    }

    public function down(): void
    {
        Schema::table('proposal_responses', function (Blueprint $table): void {
            $table->dropColumn('selected_bricks');
        });

        Schema::table('proposals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('converted_inquiry_id');
            $table->dropColumn([
                'client_email',
                'intro_media_url',
                'intro_media_path',
                'intro_media_label',
                'allow_brick_selection',
                'converted_at',
            ]);
        });
    }
};
