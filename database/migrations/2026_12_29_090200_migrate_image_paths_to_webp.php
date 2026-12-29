<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $replacements = [
        'images/editorial/formations-studio.png' => 'images/editorial/formations-studio.webp',
        'images/editorial/hero-backdrop.jpg' => 'images/editorial/hero-backdrop.webp',
        'images/editorial/method-workspace.png' => 'images/editorial/method-workspace.webp',
        'images/editorial/service-acquisition.png' => 'images/editorial/service-acquisition.webp',
        'images/editorial/service-automation.png' => 'images/editorial/service-automation.webp',
        'images/editorial/service-web-erp.png' => 'images/editorial/service-web-erp.webp',
        'images/editorial/testimonial-backdrop.png' => 'images/editorial/testimonial-backdrop.webp',
        'images/mockups/avanzza.png' => 'images/mockups/avanzza.webp',
        'images/mockups/cugit.png' => 'images/mockups/cugit.webp',
        'images/mockups/drilcon-aqua.png' => 'images/mockups/drilcon-aqua.webp',
        'images/mockups/drilcon-group.png' => 'images/mockups/drilcon-group.webp',
        'images/mockups/hellosem.png' => 'images/mockups/hellosem.webp',
        'images/mockups/inko-app.png' => 'images/mockups/inko-app.webp',
        'images/mockups/kmertrade.png' => 'images/mockups/kmertrade.webp',
        'images/mockups/main-al-ilm.png' => 'images/mockups/main-al-ilm.webp',
        'images/mockups/marius-feudjio.png' => 'images/mockups/marius-feudjio.webp',
        'images/mockups/mixxit.png' => 'images/mockups/mixxit.webp',
        'images/mockups/sem-hosting.png' => 'images/mockups/sem-hosting.webp',
        'images/people/arole-fogue.jpeg' => 'images/people/arole-fogue.webp',
        'images/people/marius-feudjio-headshot.png' => 'images/people/marius-feudjio-headshot.webp',
    ];

    public function up(): void
    {
        $targets = [
            'case_studies' => ['cover_image', 'quote_avatar'],
            'courses' => ['cover_image', 'og_image'],
            'posts' => ['cover_image', 'og_image'],
        ];

        foreach ($targets as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }
                foreach ($this->replacements as $from => $to) {
                    DB::table($table)
                        ->where($column, 'like', '%'.$from.'%')
                        ->update([
                            $column => DB::raw("REPLACE(`{$column}`, '{$from}', '{$to}')"),
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        $replacements = array_flip($this->replacements);
        $targets = [
            'case_studies' => ['cover_image', 'quote_avatar'],
            'courses' => ['cover_image', 'og_image'],
            'posts' => ['cover_image', 'og_image'],
        ];

        foreach ($targets as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }
                foreach ($replacements as $from => $to) {
                    DB::table($table)
                        ->where($column, 'like', '%'.$from.'%')
                        ->update([
                            $column => DB::raw("REPLACE(`{$column}`, '{$from}', '{$to}')"),
                        ]);
                }
            }
        }
    }
};
