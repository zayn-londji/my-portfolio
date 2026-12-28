<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('case_studies', function (Blueprint $table): void {
            if (! Schema::hasColumn('case_studies', 'is_hero_featured')) {
                $table->boolean('is_hero_featured')->default(false)->after('is_featured');
            }
            if (! Schema::hasColumn('case_studies', 'show_on_home')) {
                $table->boolean('show_on_home')->default(false)->after('is_hero_featured');
            }
            if (! Schema::hasColumn('case_studies', 'hero_badge')) {
                $table->string('hero_badge', 80)->nullable()->after('show_on_home');
            }
            if (! Schema::hasColumn('case_studies', 'quote_text')) {
                $table->text('quote_text')->nullable()->after('website_url');
            }
            if (! Schema::hasColumn('case_studies', 'quote_author')) {
                $table->string('quote_author', 160)->nullable()->after('quote_text');
            }
            if (! Schema::hasColumn('case_studies', 'quote_role')) {
                $table->string('quote_role', 160)->nullable()->after('quote_author');
            }
            if (! Schema::hasColumn('case_studies', 'quote_avatar')) {
                $table->string('quote_avatar', 255)->nullable()->after('quote_role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('case_studies', function (Blueprint $table): void {
            $columns = array_filter([
                Schema::hasColumn('case_studies', 'is_hero_featured') ? 'is_hero_featured' : null,
                Schema::hasColumn('case_studies', 'show_on_home') ? 'show_on_home' : null,
                Schema::hasColumn('case_studies', 'hero_badge') ? 'hero_badge' : null,
                Schema::hasColumn('case_studies', 'quote_text') ? 'quote_text' : null,
                Schema::hasColumn('case_studies', 'quote_author') ? 'quote_author' : null,
                Schema::hasColumn('case_studies', 'quote_role') ? 'quote_role' : null,
                Schema::hasColumn('case_studies', 'quote_avatar') ? 'quote_avatar' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
