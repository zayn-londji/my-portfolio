<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REPLACEMENTS = [
        'images/people/arole-fogue.jpeg' => 'images/people/arole-fogue.webp',
        'images/people/marius-feudjio-headshot.png' => 'images/people/marius-feudjio-headshot.webp',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('case_studies') || ! Schema::hasColumn('case_studies', 'quote_avatar')) {
            return;
        }

        foreach (self::REPLACEMENTS as $old => $new) {
            DB::table('case_studies')
                ->where('quote_avatar', $old)
                ->update(['quote_avatar' => $new]);

            DB::table('case_studies')
                ->where('quote_avatar', '/'.$old)
                ->update(['quote_avatar' => $new]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('case_studies') || ! Schema::hasColumn('case_studies', 'quote_avatar')) {
            return;
        }

        foreach (self::REPLACEMENTS as $old => $new) {
            DB::table('case_studies')
                ->where('quote_avatar', $new)
                ->update(['quote_avatar' => $old]);
        }
    }
};
