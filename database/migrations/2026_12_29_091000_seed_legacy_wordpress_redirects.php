<?php

use App\Models\Redirect;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, array{from_path: string, to_url: string, notes: string}>
     */
    private array $rules = [
        [
            'from_path' => '/me-contacter',
            'to_url' => '/contact',
            'notes' => 'Ancien site WP — Page Me contacter',
        ],
        [
            'from_path' => '/category/seo',
            'to_url' => '/blog',
            'notes' => 'Ancien site WP — Archive catégorie SEO',
        ],
        [
            'from_path' => '/realisations',
            'to_url' => '/etudes-de-cas',
            'notes' => 'Ancien site WP — Archive réalisations',
        ],
        [
            'from_path' => '/realisations/inko-app-site-web-vitrine',
            'to_url' => '/etudes-de-cas/inko-app-univers-tatouage-branding-web',
            'notes' => 'Ancien site WP — Étude de cas INKO App',
        ],
        [
            'from_path' => '/realisations/site-wordpress-seo-pour-drilcon-group-forage-btp-au-cameroun',
            'to_url' => '/etudes-de-cas/drilcon-group-erp-metier-et-seo',
            'notes' => 'Ancien site WP — Étude de cas DRILCON GROUP',
        ],
        [
            'from_path' => '/realisations/site-web-assako-sarl-btp-securite',
            'to_url' => '/etudes-de-cas',
            'notes' => 'Ancien site WP — Projet ASSAKO SARL',
        ],
        [
            'from_path' => '/realisations/ati-cm-site-wordpress-formation-it-douala',
            'to_url' => '/etudes-de-cas',
            'notes' => 'Ancien site WP — Projet ATI CM',
        ],
        [
            'from_path' => '/drupal-vs-wordpress-en-2026-comparaison-complete-guide-debutant',
            'to_url' => '/blog',
            'notes' => 'Ancien site WP — Article Drupal vs WordPress 2026 (à pointer vers l’article si republié)',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('redirects')) {
            return;
        }

        foreach ($this->rules as $rule) {
            Redirect::firstOrCreate(
                ['from_path' => Redirect::normalizePath($rule['from_path'])],
                [
                    'to_url' => $rule['to_url'],
                    'status_code' => 301,
                    'is_active' => true,
                    'notes' => $rule['notes'],
                ]
            );
        }

        Cache::forget(Redirect::CACHE_KEY);
    }

    public function down(): void
    {
        if (! Schema::hasTable('redirects')) {
            return;
        }

        foreach ($this->rules as $rule) {
            Redirect::query()
                ->where('from_path', Redirect::normalizePath($rule['from_path']))
                ->where('to_url', $rule['to_url'])
                ->where('status_code', 301)
                ->where('is_active', true)
                ->where('notes', $rule['notes'])
                ->delete();
        }
        Cache::forget(Redirect::CACHE_KEY);
    }
};
