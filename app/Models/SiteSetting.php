<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    public const CACHE_KEY = 'zayn_site_settings_all';

    public const AVATAR_PLACEHOLDER = 'images/people/avatar-placeholder.svg';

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
            'author_bio' => 'Stratège Digital · Acquisition, Web & Systèmes',
            'author_avatar' => 'images/people/zayn-londji.webp',
            'site_tagline' => 'Stratégie digitale, SEO/SEA, sites web & outils métier · Accompagnement international',
            'contact_email' => 'hello@zaynlondji.com',
            'legal_publisher_name' => 'Zayn LONDJI',
            'legal_publisher_status' => 'À compléter : statut juridique / nom de l’entreprise',
            'legal_publication_director' => 'Zayn LONDJI',
            'legal_address' => 'À compléter : adresse professionnelle',
            'legal_email' => 'hello@zaynlondji.com',
            'legal_phone' => '',
            'legal_privacy_contact' => 'hello@zaynlondji.com',
            'legal_host_name' => 'À renseigner : raison sociale de l’hébergeur',
            'legal_host_address' => 'À renseigner : adresse de l’hébergeur',
            'legal_host_url' => '',
            'legal_host' => 'À compléter : nom, adresse et coordonnées de l’hébergeur',
            'legal_cookie_banner_title' => 'Respect de votre vie privée',
            'legal_cookie_banner_text' => 'Ce site utilise les stockages nécessaires à son fonctionnement et, avec votre accord, des outils de mesure d’audience ou de suivi. Vous pouvez accepter ou refuser les traceurs optionnels et modifier votre choix à tout moment.',
            'legal_cookie_banner_mode' => 'auto',
            'legal_cookie_validity_days' => '180',
            'legal_consent_version' => '2',
            'legal_pages_noindex' => '1',
            'legal_privacy_content' => "## Responsable du traitement\n\nLe responsable du traitement est [[publisher]], joignable à [[privacy_contact]]. Cette adresse permet de poser une question ou d’exercer vos droits relatifs aux données personnelles.\n\n## Données et utilisations\n\n**Demandes de contact.** Le formulaire peut recueillir votre nom, adresse e-mail, organisation, sujet et message. Ces informations servent à répondre à votre demande et assurer le suivi de l’échange.\n\n**Compte et formations.** Lors de la création d’un compte, le site traite le nom, l’adresse e-mail et les informations de connexion nécessaires à l’accès à l’espace membre et aux contenus achetés.\n\n**Commandes et paiements.** Les commandes enregistrent les coordonnées du client, le produit, le montant, la devise, le moyen de paiement, le statut et les références de transaction. Les paiements sont traités par le prestataire choisi au paiement. Les données complètes de carte bancaire ne sont pas demandées par ce site.\n\n**Sécurité et mesure.** Des journaux techniques peuvent être utilisés pour protéger le site et diagnostiquer les erreurs. Les outils de mesure et de marketing configurés dans l’administration ne sont chargés qu’après votre accord lorsqu’ils nécessitent un consentement.\n\n## Finalités et fondements\n\nLes demandes de devis sont traitées pour répondre aux démarches que vous initiez. Les comptes, commandes et accès aux formations sont traités pour fournir le service demandé et gérer le contrat. Certaines données de transaction peuvent être conservées pour satisfaire aux obligations légales applicables. La sécurité et le diagnostic technique reposent sur l’intérêt à protéger et maintenir le site. Les traceurs optionnels sont activés sur la base de votre consentement lorsqu’il est requis.\n\n## Durées de conservation\n\nLes données sont conservées pendant la durée nécessaire à la finalité concernée, puis supprimées ou archivées lorsque la loi le permet. Les pièces et références de transaction peuvent être soumises à des durées légales de conservation distinctes. Les durées exactes doivent être fixées et appliquées par le responsable du site selon les pays et obligations concernés.\n\n## Prestataires et transferts\n\nLes données utiles peuvent être traitées par les prestataires d’hébergement, d’envoi d’e-mails, de paiement et les outils de mesure effectivement activés. Certains prestataires peuvent traiter des données depuis un autre pays. La liste des services configurés doit être vérifiée avant publication et complétée avec leurs pays de traitement et garanties applicables.\n\n## Choix de cookies\n\nLe choix d’accepter ou de refuser les traceurs optionnels est conservé dans le cookie de première partie « zl_cookie_choice » avec la version du choix et sa date d’expiration. Ce choix n’est pas associé à un compte et n’est pas transmis à une base de consentements serveur.\n\n## Vos droits\n\nSelon les règles applicables à votre situation, vous pouvez demander l’accès, la rectification, l’effacement ou la limitation du traitement, vous opposer à certains usages, demander la portabilité des données que vous avez fournies et retirer un consentement. Contactez [[privacy_contact]]. Vous pouvez également adresser une réclamation à l’autorité de protection des données compétente.\n\n## Sécurité et mises à jour\n\nDes mesures techniques et organisationnelles sont mises en place pour protéger les informations. Cette politique peut évoluer lorsque les fonctionnalités, prestataires ou règles applicables changent.\n\nDernière mise à jour : [[updated]].",
            'legal_cookies_content' => "## Stockages nécessaires\n\nLe site utilise des stockages techniques nécessaires aux sessions, à la sécurité et aux fonctionnalités demandées. Ils ne sont pas utilisés pour établir un profil publicitaire.\n\n## Traceurs optionnels\n\nLes outils de mesure et de marketing configurés sur le site sont bloqués avant votre choix. Ils ne sont activés qu’après votre accord. Les outils actuellement renseignés dans l’administration sont : [[tracking_tools]].\n\n## Gérer votre choix\n\nLes boutons « Tout accepter » et « Tout refuser » sont proposés ensemble. Le lien « Gérer mes cookies » dans le pied de page permet de modifier ou retirer votre choix. Le choix enregistré dans votre navigateur expire après [[cookie_days]] jours.\n\n## Prestataires\n\nQuand un traceur optionnel est accepté, son fournisseur peut recevoir des données de navigation depuis votre appareil. Consultez la politique de confidentialité de chaque fournisseur et vérifiez les durées et transferts applicables avant d’activer un outil.\n\nDernière mise à jour : [[updated]].",
            'legal_notice_content' => "## Éditeur du site\n\n**Nom :** [[publisher]]  \n**Statut :** [[status]]  \n**Adresse :** [[address]]  \n**E-mail :** [[email]]  \n**Directeur de publication :** [[director]]\n\n## Hébergement\n\n**Hébergeur :** [[host_name]]  \n**Adresse :** [[host_address]]  \n**Site :** [[host_url]]\n\n## Propriété intellectuelle\n\nLes textes, visuels, marques et éléments de ce site sont protégés par les règles applicables. Toute reproduction ou réutilisation au-delà des exceptions légales requiert l’autorisation de leurs titulaires.\n\n## Liens et responsabilité\n\nLes liens vers des sites tiers sont fournis pour faciliter la navigation. Leur contenu et leurs pratiques relèvent de leurs éditeurs respectifs.\n\nDernière mise à jour : [[updated]].",
            'legal_terms_content' => "## Objet et acceptation\n\nLes présentes conditions décrivent les règles d’utilisation du site zaynlondji.com, de ses contenus, de l’espace membre et des fonctionnalités de commande. En naviguant sur le site ou en créant un compte, vous acceptez les règles applicables à la fonctionnalité utilisée.\n\n## Contenus et services\n\nLe site présente des services de conseil et de réalisation, des articles, des ressources et des formations. La prise de contact ne constitue pas à elle seule un devis ou un engagement contractuel. Le périmètre, le prix, le calendrier et les modalités d’une mission sont définis séparément dans une proposition acceptée par les parties.\n\n## Comptes et accès\n\nVous devez fournir des informations exactes, protéger vos identifiants et nous signaler tout accès non autorisé. Les accès aux formations ou contenus premium sont personnels et limités au produit commandé, selon les informations affichées lors de l’achat.\n\n## Achats et paiements\n\nLe prix, la devise, le contenu fourni et les moyens de paiement disponibles sont indiqués avant confirmation de la commande. Une commande est considérée comme payée après confirmation du prestataire de paiement ou validation manuelle. Les conditions de remboursement et le droit de rétractation dépendent du produit, de votre pays et des règles applicables ; ils doivent être précisés avant la mise en vente de chaque offre.\n\n## Propriété intellectuelle et usage\n\nLes contenus du site et les supports de formation ne peuvent être copiés, revendus, diffusés publiquement ou utilisés pour contourner les contrôles d’accès sans autorisation. Les droits accordés sur un livrable de mission sont définis dans le contrat ou le devis correspondant.\n\n## Disponibilité et responsabilité\n\nLe site peut être temporairement indisponible pour maintenance, sécurité ou incident technique. Les informations éditoriales sont fournies à titre informatif. Les décisions prises à partir de ces contenus restent sous la responsabilité de l’utilisateur, sauf engagement écrit spécifique.\n\n## Données personnelles et évolution\n\nLe traitement des données personnelles est décrit dans la politique de confidentialité. Les présentes conditions peuvent être mises à jour ; la version publiée sur cette page s’applique à compter de sa date de mise à jour.\n\n## Contact\n\nPour toute question relative au site ou aux présentes conditions, contactez [[contact]].\n\nDernière mise à jour : [[updated]].",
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

    public static function authorAvatarUrl(?array $site = null): string
    {
        $raw = trim((string) (($site ?? self::allKeyed())['author_avatar'] ?? ''));
        $target = $raw !== '' ? $raw : self::AVATAR_PLACEHOLDER;

        return (string) (app(\App\Services\SeoService::class)->resolveImageUrl($target) ?? asset(self::AVATAR_PLACEHOLDER));
    }

    public static function authorAvatarObjectClass(?array $site = null): string
    {
        $raw = trim((string) (($site ?? self::allKeyed())['author_avatar'] ?? ''));

        return str_contains($raw, 'zayn-londji.webp') ? 'object-[center_38%]' : 'object-center';
    }

    public static function authorBio(?array $site = null): string
    {
        $all = $site ?? self::allKeyed();
        $bio = trim((string) ($all['author_bio'] ?? ''));
        if ($bio !== '') {
            return $bio;
        }

        $legacy = trim((string) ($all['footer_role_label'] ?? ''));

        return $legacy !== '' ? $legacy : 'Stratège Digital · Acquisition, Web & Systèmes';
    }
}
