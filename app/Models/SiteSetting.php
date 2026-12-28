<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    public const CACHE_KEY = 'zayn_site_settings_all';

    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    public static function defaults(): array
    {
        return [
            // Identité & Contact
            'site_name' => 'Zayn LONDJI',
            'site_tagline' => 'Stratégie digitale, SEO/SEA, sites web & outils métier · Accompagnement international',
            'contact_email' => 'hello@zaynlondji.com',
            'whatsapp_number' => '',
            'booking_url' => '',
            'header_cta_label' => 'Discuter d’un projet',

            // Page d'accueil (No-code)
            'home_hero_title' => 'Attirez des clients. Structurez votre croissance.',
            'home_hero_subtitle' => 'Stratégie digitale, référencement Google (SEO), campagnes publicitaires (Google Ads & Meta Ads), sites web professionnels et outils métier sur mesure : j’accompagne les entreprises qui veulent une présence en ligne rentable et une organisation plus fluide.',
            'home_hero_primary_cta' => 'Découvrir mes services',
            'home_hero_secondary_cta' => 'Voir des réalisations',
            'home_problem_statement' => 'Un site sans visibilité ne vend pas. Des outils dispersés freinent votre croissance.',
            'home_proof_label' => 'Entreprises & projets accompagnés',
            'home_client_logos' => 'DRILCON GROUP, OGTI SAFETY, MARIUS FEUDJIO, HelloSEM, AVANZZA SL., SEM Hosting, KMERTRADE, CUGIT',
            'home_show_hero_card' => '1',
            'home_hero_card_badge' => 'Étude de cas',
            'home_services_title' => 'Comment je peux vous aider',
            'home_services_lead' => 'Chaque entreprise fait face à un frein prioritaire : manquer de clients qualifiés, convertir trop peu sur son site ou perdre des heures sur l’opérationnel. Voici les trois leviers sur lesquels j’interviens.',
            'home_zayn_quote' => 'Je prends le temps de comprendre votre activité et vos objectifs avant de recommander la moindre solution. Voyons ensemble les leviers qui auront le plus d’impact pour vous.',
            'home_cta_badge' => 'Échange découverte gratuit · 30 min',
            'home_cta_title' => 'Faisons le point sur vos objectifs et les leviers qui feront la différence.',
            'home_cta_text' => 'Besoin d’attirer plus de clients qualifiés, refondre votre site, lancer des campagnes Google/Meta Ads ou structurer vos outils internes ? Parlons-en directement.',
            'home_show_comparison' => '1',
            'home_show_formations' => '1',
            'home_show_testimonials' => '1',
            'home_show_case_studies' => '1',
            'home_show_pricing' => '1',
            'home_show_faq' => '1',
            'home_show_blog' => '1',
            'home_show_video_service' => '0',

            // Annonce & Footer
            'announcement_enabled' => '0',
            'announcement_text' => '',
            'announcement_url' => '',
            'footer_headline_muted' => 'Visibilité en berne, campagnes peu rentables, outils dispersés.',
            'footer_headline_strong' => 'Transformons votre digital en levier concret.',
            'footer_role_label' => 'Stratège Digital · Acquisition, Web & Systèmes',

            // Réseaux sociaux & Communauté
            'whatsapp_group_url' => '',
            'social_facebook' => '',
            'social_linkedin' => 'https://www.linkedin.com/in/zayn-londji',
            'social_github' => 'https://github.com/zaynlondji',
            'social_instagram' => 'https://www.instagram.com/zaynlondji',
            'social_youtube' => '',
            'social_x' => '',

            // Commerce & Paiements
            'default_currency' => 'EUR',
            'eur_to_xaf_rate' => '655',
            'gateway_paypal_enabled' => '1',
            'gateway_stripe_enabled' => '0',
            'gateway_mobile_money_enabled' => '1',
            'gateway_manual_enabled' => '1',
            'manual_payment_instructions' => 'Paiement par virement bancaire ou Mobile Money manuel : envoyez la preuve avec votre référence de commande pour activation immédiate.',

            // SEO Global & Scripts
            'default_meta_title' => 'Zayn LONDJI — Acquisition digitale, sites web & outils métier',
            'default_meta_description' => 'Stratégie digitale, SEO, campagnes Google Ads & Meta Ads, sites web professionnels, ERP/CRM sur mesure et automatisations IA pour entreprises.',
            'head_scripts' => '',
        ];
    }

    public static function allKeyed(): array
    {
        $defaults = self::defaults();

        if (! Schema::hasTable('site_settings')) {
            return $defaults;
        }

        $stored = Cache::remember(self::CACHE_KEY, 3600, function (): array {
            return self::query()->pluck('value', 'key')->all();
        });

        return array_merge($defaults, $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::allKeyed();

        $value = $all[$key] ?? $default;

        if ($value === null || $value === '') {
            return $default ?? (self::defaults()[$key] ?? null);
        }

        return $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::allKeyed()[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function setMany(array $data, string $group = 'general'): void
    {
        foreach ($data as $key => $value) {
            $normalized = is_bool($value) ? ($value ? '1' : '0') : (is_array($value) ? json_encode($value) : (string) ($value ?? ''));

            self::updateOrCreate(
                ['key' => $key],
                ['value' => $normalized, 'group' => $group]
            );
        }

        Cache::forget(self::CACHE_KEY);
    }
}
