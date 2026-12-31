<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table): void {
            $table->boolean('allow_pdf_download')->default(true)->after('is_active');
            $table->boolean('notify_on_open')->default(true)->after('allow_pdf_download');
            $table->boolean('notify_on_response')->default(true)->after('notify_on_open');
            $table->unsignedInteger('pdf_downloads_count')->default(0)->after('whatsapp_clicks_count');
            $table->timestamp('first_open_notified_at')->nullable()->after('sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table): void {
            $table->dropColumn([
                'allow_pdf_download',
                'notify_on_open',
                'notify_on_response',
                'pdf_downloads_count',
                'first_open_notified_at',
            ]);
        });
    }
};
