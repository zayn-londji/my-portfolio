<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('case_studies')
            ->where('slug', 'ogti-safety-center-acquisition-seo')
            ->update([
                'metrics' => json_encode([
                    ['value' => '1re', 'suffix' => '', 'label' => 'Position Google sur « Formation travail et sauvetage en hauteur »'],
                    ['value' => '1re', 'suffix' => '', 'label' => 'Position Google sur « Premiers Secours en Entreprise et Réanimation Cardio-Pulmonaire (SST / RCP / AED) »'],
                ], JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('case_studies')
            ->where('slug', 'ogti-safety-center-acquisition-seo')
            ->update([
                'metrics' => json_encode([
                    ['value' => '1re', 'suffix' => '', 'label' => 'Position Google sur « Formation travail et sauvetage en hauteur »'],
                    ['value' => '5', 'suffix' => ' leviers', 'label' => 'Site web, SEO, publicité, données et automatisation'],
                ], JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
    }
};
