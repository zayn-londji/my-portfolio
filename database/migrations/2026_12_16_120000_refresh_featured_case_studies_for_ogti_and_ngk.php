<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $this->upsertCaseStudy('ogti-safety-center-acquisition-seo', [
            'title' => 'Comment OGTI Safety Center s’est hissé en première position sur Google.',
            'client_name' => 'OGTI Safety Center',
            'industry' => 'Formation en sécurité au travail',
            'timeline' => 'Site web & acquisition digitale',
            'category' => 'SEO & visibilité',
            'summary' => 'HelloSEM a coordonné le site web, le référencement, les campagnes publicitaires, les données et l’automatisation pour faire connaître les formations OGTI. Le site apparaît en première position sur Google pour la recherche « Formation travail et sauvetage en hauteur ».',
            'challenge' => 'OGTI Safety Center propose des formations spécialisées en sécurité au travail, notamment le travail en hauteur, le sauvetage, les équipements de protection et le HSE/QHSE. L’enjeu était de rendre ces formations plus faciles à trouver par les entreprises et leurs équipes.',
            'solution' => 'Avec HelloSEM, le projet a réuni le site web, le référencement naturel, la publicité en ligne, le suivi des données et l’automatisation. Cette approche coordonnée a permis de positionner le site en première place sur Google pour la recherche « Formation travail et sauvetage en hauteur », selon la référence présentée par HelloSEM.',
            'deliverables' => json_encode([
                'Site web OGTI Safety Center',
                'Référencement naturel (SEO)',
                'Publicité en ligne (PPC)',
                'Données & tableaux de bord',
                'Automatisation',
            ], JSON_UNESCAPED_UNICODE),
            'metrics' => json_encode([
                ['value' => '1re', 'suffix' => '', 'label' => 'Position Google sur « Formation travail et sauvetage en hauteur »'],
                ['value' => '5', 'suffix' => ' leviers', 'label' => 'Site web, SEO, publicité, données et automatisation'],
            ], JSON_UNESCAPED_UNICODE),
            'cover_image' => '/images/case-studies/ogti-fire-training.webp',
            'website_url' => 'https://www.ogti-safety.com/',
            'is_featured' => true,
            'sort_order' => 0,
        ], $now);

        $this->upsertCaseStudy('ngk-hotel-apartment-marketing-hotelier', [
            'title' => 'Donner plus de visibilité à NGK Hotel Apartment auprès des voyageurs.',
            'client_name' => 'NGK Hotel Apartment',
            'industry' => 'Hôtellerie',
            'timeline' => 'Marketing hôtelier',
            'category' => 'Hôtellerie & réservation',
            'summary' => 'HelloSEM présente NGK Hotel Apartment parmi ses projets clients, avec un accompagnement autour du marketing hôtelier et des plateformes de réservation en ligne (Booking/OTA).',
            'challenge' => 'Aider les voyageurs à découvrir l’établissement et à trouver les informations utiles pour préparer leur séjour.',
            'solution' => 'Le projet s’inscrit dans une démarche de marketing hôtelier et de visibilité sur les plateformes de réservation en ligne, notamment Booking et les OTA.',
            'deliverables' => json_encode([
                'Marketing hôtelier',
                'Visibilité sur les plateformes de réservation (OTA)',
            ], JSON_UNESCAPED_UNICODE),
            'metrics' => json_encode([], JSON_UNESCAPED_UNICODE),
            'cover_image' => '/images/case-studies/ngk-hotel-apartment.webp',
            'website_url' => null,
            'is_featured' => false,
            'sort_order' => 1,
        ], $now);

        DB::table('case_studies')->where('slug', 'marius-feudjio-ecosysteme-digital-complet')->update([
            'is_featured' => false,
            'sort_order' => 2,
            'updated_at' => $now,
        ]);
        DB::table('case_studies')->where('slug', 'drilcon-group-erp-metier-et-seo')->update([
            'is_featured' => false,
            'sort_order' => 3,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        $now = now();

        DB::table('case_studies')->where('slug', 'ngk-hotel-apartment-marketing-hotelier')->delete();

        DB::table('case_studies')->where('slug', 'ogti-safety-center-acquisition-seo')->update([
            'title' => 'Accélération de la visibilité organique et structuration de l’acquisition pour OGTI Safety Center.',
            'industry' => 'Formation & Sécurité Industrielle',
            'timeline' => 'Croissance SEO',
            'category' => 'SEO & Acquisition',
            'summary' => 'Audit technique, refonte sémantique et architecture de contenus pensée pour capter les décideurs et responsables HSE sur Google.',
            'challenge' => 'Un catalogue de formations pointu mais sous-exposé sur les moteurs de recherche face à des acteurs historiques.',
            'solution' => 'Cartographie complète des intentions de recherche métier, optimisation technique et maillage interne, création de pages piliers orientées conversion et suivi continu des positions.',
            'deliverables' => json_encode([
                'Audit SEO technique & sémantique',
                'Architecture de pages orientées intention',
                'Optimisation Google Business & autorité locale',
                'Reporting & pilotage des KPIs',
            ], JSON_UNESCAPED_UNICODE),
            'metrics' => json_encode([
                ['value' => '+210', 'suffix' => '%', 'label' => 'Trafic organique qualifié'],
                ['value' => 'Top 5', 'suffix' => '', 'label' => 'Sur les requêtes formation sécurité'],
                ['value' => '2.6', 'suffix' => 'x', 'label' => 'Volume de demandes entrantes'],
            ], JSON_UNESCAPED_UNICODE),
            'cover_image' => '/images/mockups/ogti-safety-center.jpg',
            'website_url' => null,
            'is_featured' => true,
            'sort_order' => 3,
            'updated_at' => $now,
        ]);

        DB::table('case_studies')->where('slug', 'marius-feudjio-ecosysteme-digital-complet')->update([
            'is_featured' => true,
            'sort_order' => 1,
            'updated_at' => $now,
        ]);
        DB::table('case_studies')->where('slug', 'drilcon-group-erp-metier-et-seo')->update([
            'is_featured' => true,
            'sort_order' => 2,
            'updated_at' => $now,
        ]);
    }

    private function upsertCaseStudy(string $slug, array $attributes, mixed $now): void
    {
        $existing = DB::table('case_studies')->where('slug', $slug)->first();

        DB::table('case_studies')->updateOrInsert(
            ['slug' => $slug],
            array_merge($attributes, [
                'published_at' => $existing?->published_at ?? $now,
                'created_at' => $existing?->created_at ?? $now,
                'updated_at' => $now,
            ]),
        );
    }
};
