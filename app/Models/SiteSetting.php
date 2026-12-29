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
            'legal_publisher_name' => 'Zayn LONDJI',
            'legal_publisher_status' => 'À compléter : statut juridique / nom de l’entreprise',
            'legal_address' => 'À compléter : adresse professionnelle',
            'legal_host' => 'À compléter : nom, adresse et coordonnées de l’hébergeur',
            'legal_privacy_content' => "## Responsable du traitement\n\nLe responsable du traitement est Zayn LONDJI, joignable à hello@zaynlondji.com. **À compléter avant publication** : identité juridique et adresse professionnelle.\n\n## Données traitées\n\nSelon votre utilisation du site, les données peuvent inclure les coordonnées transmises via le formulaire de contact, les informations de compte, les commandes et leur suivi, ainsi que les données de navigation associées aux outils de mesure activés. Les données de paiement sont traitées par le prestataire choisi ; le site ne doit pas conserver les numéros complets de carte.\n\n## Finalités et bases\n\nLes données servent à répondre aux demandes, gérer les comptes et fournir les contenus achetés, exécuter les commandes, assurer la sécurité du site et, si vous l’autorisez, mesurer l’audience ou les campagnes. Les bases et durées applicables doivent être précisées selon chaque traitement et les obligations comptables.\n\n## Destinataires et transferts\n\nLes données peuvent être accessibles aux prestataires d’hébergement, de paiement, de messagerie et de mesure effectivement utilisés. **À compléter** avec leurs noms, pays de traitement et garanties de transfert applicables.\n\n## Vos droits\n\nVous pouvez demander l’accès, la rectification, l’effacement, la limitation ou vous opposer à certains traitements, et retirer votre consentement à tout moment. Écrivez à hello@zaynlondji.com. Vous pouvez également saisir l’autorité de protection des données compétente dans votre pays.\n\n## Mise à jour\n\nDernière mise à jour : à renseigner.",
            'legal_cookies_content' => "## Comment les cookies sont utilisés\n\nLes cookies strictement nécessaires au fonctionnement du site peuvent être utilisés pour les sessions, la sécurité et les fonctions demandées. Les outils de mesure d’audience et de marketing configurés dans l’administration restent bloqués jusqu’à votre choix.\n\n## Votre choix\n\nVous pouvez accepter ou refuser les traceurs optionnels avec la même facilité. Le lien « Gérer mes cookies » en bas de page permet de modifier ou retirer votre choix. Celui-ci est conservé dans votre navigateur pendant six mois, puis il vous sera redemandé.\n\n## Outils activés\n\nLa liste des outils réellement utilisés est définie dans les paramètres Tracking de l’administration. Leur nom, finalité, durée et éventuels transferts doivent être vérifiés et documentés avant mise en production.\n\nDernière mise à jour : à renseigner.",
            'legal_notice_content' => "## Éditeur\n\nNom : [[publisher]]\n\nStatut juridique : [[status]]\n\nAdresse : [[address]]\n\nContact : hello@zaynlondji.com\n\n## Hébergement\n\n[[host]]\n\n## Propriété intellectuelle\n\nLes contenus publiés sur ce site sont protégés. Toute reproduction ou réutilisation doit faire l’objet d’une autorisation préalable, sauf exception légale.\n\n## Publication\n\nDirecteur de publication : [[publisher]]. Date de dernière mise à jour : à renseigner.",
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

            // Tracking, Pixels & Scripts
            'tracking_enabled' => '1',
            'tracking_exclude_admins' => '1',
            'tracking_only_production' => '0',
            'tracking_exclude_private_routes' => '1',
            'tracking_clarity_id' => '',
            'tracking_meta_pixel_id' => '',
            'tracking_ga4_id' => '',
            'tracking_gtm_id' => '',
            'tracking_google_ads_id' => '',
            'tracking_tiktok_pixel_id' => '',
            'tracking_linkedin_partner_id' => '',
            'tracking_hotjar_id' => '',
            'tracking_plausible_domain' => '',
            'tracking_plausible_script_url' => '',
            'tracking_umami_website_id' => '',
            'tracking_umami_script_url' => '',
            'head_scripts' => '',
            'body_start_scripts' => '',
            'body_end_scripts' => '',

            // SEO Global
            'default_meta_title' => 'Zayn LONDJI — Acquisition digitale, web & outils métier',
            'default_meta_description' => 'Stratégie digitale, SEO, campagnes Google Ads & Meta Ads, sites web professionnels, ERP/CRM sur mesure et automatisations IA pour entreprises.',
            'seo_site_url' => '',
            'seo_default_og_image' => '/images/brand/og-default.png',
            'seo_twitter_handle' => '',
            'seo_google_verification' => '',
            'seo_bing_verification' => '',
            'seo_meta_verification' => '',
            'seo_robots_default' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'seo_robots_extra' => '',
            'seo_allow_ai_crawlers' => '1',
            'seo_enable_llms_txt' => '1',
            'seo_index_home' => '1',
            'seo_index_services' => '1',
            'seo_index_case_studies' => '1',
            'seo_index_courses' => '1',
            'seo_index_blog' => '1',
            'seo_index_about' => '1',
            'seo_index_contact' => '1',
            'seo_index_posts' => '1',
            'seo_index_case_study_items' => '1',
            'seo_index_course_items' => '1',
            'seo_noindex_filtered_queries' => '1',
            'seo_auto_redirect_slug_change' => '1',
            'seo_auto_redirect_parent' => '1',
            'seo_auto_redirect_parent_code' => '301',
            'seo_404_fallback_home' => '0',
            'seo_enable_404_monitor' => '1',
            'seo_indexnow_key' => '',
            'seo_schema_job_title' => 'Stratège Digital · Acquisition, Web & Systèmes',
            'seo_schema_area_served' => 'Cameroun, Afrique francophone, Europe',
            'seo_schema_knows_about' => 'SEO, Google Ads, Meta Ads, Développement WordPress, Laravel, ERP/CRM sur mesure, Automatisation IA',
            'seo_page_services_title' => 'Services SEO, Web & Automatisation — Zayn LONDJI',
            'seo_page_services_description' => 'Référencement Google (SEO), campagnes Google Ads & Meta Ads, sites WordPress/Drupal, ERP/CRM Laravel et automatisations IA pour entreprises.',
            'seo_page_case_studies_title' => 'Études de cas & Réalisations — Zayn LONDJI',
            'seo_page_case_studies_description' => 'Projets réels accompagnés en SEO, acquisition publicitaire, refonte web, ERP métier et automatisation au Cameroun, en Afrique et en Europe.',
            'seo_page_courses_title' => 'Formations SEO, Ads & IA — Zayn LONDJI',
            'seo_page_courses_description' => 'Formations pratiques en référencement naturel (SEO), campagnes publicitaires et automatisations IA, avec accès à vie et supports téléchargeables.',
            'seo_page_blog_title' => 'Blog Stratégie, SEO & IA — Zayn LONDJI',
            'seo_page_blog_description' => 'Articles libres, analyses terrain et guides SEO, acquisition digitale, développement web et automatisation IA pour dirigeants et équipes.',
            'seo_page_about_title' => 'À propos de Zayn LONDJI — Stratège Digital',
            'seo_page_about_description' => 'Parcours et approche de Zayn LONDJI : acquisition digitale, SEO/SEA, sites web professionnels, ERP métier Laravel et automatisations IA.',
            'seo_page_contact_title' => 'Contact & Échange découverte — Zayn LONDJI',
            'seo_page_contact_description' => 'Présentez votre projet en SEO, Google/Meta Ads, création de site web, ERP sur mesure ou automatisation IA pour planifier un échange.',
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
        Cache::forget('zayn_seo_sitemap_xml');
    }
}
