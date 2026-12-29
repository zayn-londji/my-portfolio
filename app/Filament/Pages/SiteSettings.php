<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\CacheMaintenanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SiteSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.site-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?string $navigationLabel = 'Paramètres du site';

    protected static ?string $title = 'Paramètres globaux du site';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = SiteSetting::allKeyed();

        $this->form->fill([
            'site_name' => $settings['site_name'],
            'site_tagline' => $settings['site_tagline'],
            'contact_email' => $settings['contact_email'],
            'legal_publisher_name' => $settings['legal_publisher_name'],
            'legal_publisher_status' => $settings['legal_publisher_status'],
            'legal_address' => $settings['legal_address'],
            'legal_host' => $settings['legal_host'],
            'legal_privacy_content' => $settings['legal_privacy_content'],
            'legal_cookies_content' => $settings['legal_cookies_content'],
            'legal_notice_content' => $settings['legal_notice_content'],
            'whatsapp_number' => $settings['whatsapp_number'],
            'booking_url' => $settings['booking_url'],
            'header_cta_label' => $settings['header_cta_label'],

            'home_hero_title' => $settings['home_hero_title'],
            'home_hero_subtitle' => $settings['home_hero_subtitle'],
            'home_hero_primary_cta' => $settings['home_hero_primary_cta'],
            'home_hero_secondary_cta' => $settings['home_hero_secondary_cta'],
            'home_problem_statement' => $settings['home_problem_statement'],
            'home_proof_label' => $settings['home_proof_label'],
            'home_client_logos' => $settings['home_client_logos'],
            'home_show_hero_card' => filter_var($settings['home_show_hero_card'], FILTER_VALIDATE_BOOLEAN),
            'home_hero_card_badge' => $settings['home_hero_card_badge'],
            'home_services_title' => $settings['home_services_title'],
            'home_services_lead' => $settings['home_services_lead'],
            'home_zayn_quote' => $settings['home_zayn_quote'],
            'home_cta_badge' => $settings['home_cta_badge'],
            'home_cta_title' => $settings['home_cta_title'],
            'home_cta_text' => $settings['home_cta_text'],
            'home_show_comparison' => filter_var($settings['home_show_comparison'], FILTER_VALIDATE_BOOLEAN),
            'home_show_formations' => filter_var($settings['home_show_formations'], FILTER_VALIDATE_BOOLEAN),
            'home_show_testimonials' => filter_var($settings['home_show_testimonials'], FILTER_VALIDATE_BOOLEAN),
            'home_show_case_studies' => filter_var($settings['home_show_case_studies'], FILTER_VALIDATE_BOOLEAN),
            'home_show_pricing' => filter_var($settings['home_show_pricing'], FILTER_VALIDATE_BOOLEAN),
            'home_show_faq' => filter_var($settings['home_show_faq'], FILTER_VALIDATE_BOOLEAN),
            'home_show_blog' => filter_var($settings['home_show_blog'], FILTER_VALIDATE_BOOLEAN),
            'home_show_video_service' => filter_var($settings['home_show_video_service'], FILTER_VALIDATE_BOOLEAN),

            'announcement_enabled' => filter_var($settings['announcement_enabled'], FILTER_VALIDATE_BOOLEAN),
            'announcement_text' => $settings['announcement_text'],
            'announcement_url' => $settings['announcement_url'],
            'footer_headline_muted' => $settings['footer_headline_muted'],
            'footer_headline_strong' => $settings['footer_headline_strong'],
            'footer_role_label' => $settings['footer_role_label'],

            'whatsapp_group_url' => $settings['whatsapp_group_url'],
            'social_facebook' => $settings['social_facebook'],
            'social_linkedin' => $settings['social_linkedin'],
            'social_github' => $settings['social_github'],
            'social_instagram' => $settings['social_instagram'],
            'social_youtube' => $settings['social_youtube'],
            'social_x' => $settings['social_x'],

            'default_currency' => $settings['default_currency'],
            'eur_to_xaf_rate' => $settings['eur_to_xaf_rate'],
            'gateway_paypal_enabled' => filter_var($settings['gateway_paypal_enabled'], FILTER_VALIDATE_BOOLEAN),
            'gateway_stripe_enabled' => filter_var($settings['gateway_stripe_enabled'], FILTER_VALIDATE_BOOLEAN),
            'gateway_mobile_money_enabled' => filter_var($settings['gateway_mobile_money_enabled'], FILTER_VALIDATE_BOOLEAN),
            'gateway_manual_enabled' => filter_var($settings['gateway_manual_enabled'], FILTER_VALIDATE_BOOLEAN),
            'manual_payment_instructions' => $settings['manual_payment_instructions'],

            'tracking_enabled' => filter_var($settings['tracking_enabled'], FILTER_VALIDATE_BOOLEAN),
            'tracking_exclude_admins' => filter_var($settings['tracking_exclude_admins'], FILTER_VALIDATE_BOOLEAN),
            'tracking_only_production' => filter_var($settings['tracking_only_production'], FILTER_VALIDATE_BOOLEAN),
            'tracking_exclude_private_routes' => filter_var($settings['tracking_exclude_private_routes'], FILTER_VALIDATE_BOOLEAN),
            'tracking_clarity_id' => $settings['tracking_clarity_id'],
            'tracking_meta_pixel_id' => $settings['tracking_meta_pixel_id'],
            'tracking_ga4_id' => $settings['tracking_ga4_id'],
            'tracking_gtm_id' => $settings['tracking_gtm_id'],
            'tracking_google_ads_id' => $settings['tracking_google_ads_id'],
            'tracking_tiktok_pixel_id' => $settings['tracking_tiktok_pixel_id'],
            'tracking_linkedin_partner_id' => $settings['tracking_linkedin_partner_id'],
            'tracking_hotjar_id' => $settings['tracking_hotjar_id'],
            'tracking_plausible_domain' => $settings['tracking_plausible_domain'],
            'tracking_plausible_script_url' => $settings['tracking_plausible_script_url'],
            'tracking_umami_website_id' => $settings['tracking_umami_website_id'],
            'tracking_umami_script_url' => $settings['tracking_umami_script_url'],
            'seo_google_verification' => $settings['seo_google_verification'],
            'seo_bing_verification' => $settings['seo_bing_verification'],
            'seo_meta_verification' => $settings['seo_meta_verification'],
            'head_scripts' => $settings['head_scripts'],
            'body_start_scripts' => $settings['body_start_scripts'],
            'body_end_scripts' => $settings['body_end_scripts'],

            'default_meta_title' => $settings['default_meta_title'],
            'default_meta_description' => $settings['default_meta_description'],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Configuration du site')
                    ->tabs([
                        Tab::make('Identité & Contact')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->schema([
                                Section::make('Informations publiques')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('site_name')
                                            ->label('Nom affiché')
                                            ->required(),

                                        TextInput::make('contact_email')
                                            ->label('Email de contact public')
                                            ->email()
                                            ->required(),

                                        TextInput::make('site_tagline')
                                            ->label('Signature / Bio courte (Footer)')
                                            ->columnSpanFull(),

                                        TextInput::make('header_cta_label')
                                            ->label('Texte du bouton CTA (Barre de navigation)'),

                                        TextInput::make('booking_url')
                                            ->label('Lien de prise de rendez-vous (Calendly / Cal.com)')
                                            ->placeholder('Laissez vide pour renvoyer vers /contact')
                                            ->url(),

                                        TextInput::make('whatsapp_number')
                                            ->label('Numéro WhatsApp (format international)')
                                            ->placeholder('ex. +2376XXXXXXXX'),
                                    ]),
                            ]),

                        Tab::make('Page d’accueil')
                            ->icon(Heroicon::OutlinedHome)
                            ->schema([
                                Section::make('Section Hero & Carte vedette')
                                    ->description('Modifiez librement les textes d’accroche, les boutons et le badge de la carte flottante sans toucher au code.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('home_hero_title')
                                            ->label('Titre principal du Hero')
                                            ->required()
                                            ->columnSpanFull(),

                                        Textarea::make('home_hero_subtitle')
                                            ->label('Sous-titre du Hero')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        TextInput::make('home_hero_primary_cta')
                                            ->label('Bouton principal (bleu)'),

                                        TextInput::make('home_hero_secondary_cta')
                                            ->label('Lien secondaire'),

                                        Textarea::make('home_problem_statement')
                                            ->label('Phrase de transition au scroll')
                                            ->rows(2)
                                            ->columnSpanFull(),

                                        TextInput::make('home_proof_label')
                                            ->label('Libellé preuve sociale (bas gauche)'),

                                        TextInput::make('home_hero_card_badge')
                                            ->label('Badge par défaut de la carte Hero')
                                            ->placeholder('ex. Étude de cas'),

                                        TextInput::make('home_client_logos')
                                            ->label('Noms / marques affichés (séparés par des virgules)')
                                            ->columnSpanFull(),

                                        Toggle::make('home_show_hero_card')
                                            ->label('Afficher la carte flottante d’étude de cas dans le Hero')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Affichage des blocs de l’accueil')
                                    ->description('Activez ou masquez chaque section selon vos priorités du moment.')
                                    ->columns(3)
                                    ->schema([
                                        Toggle::make('home_show_comparison')->label('Bloc Avant / Après'),
                                        Toggle::make('home_show_formations')->label('Bloc Formations'),
                                        Toggle::make('home_show_testimonials')->label('Retours clients'),
                                        Toggle::make('home_show_case_studies')->label('Études de cas'),
                                        Toggle::make('home_show_pricing')->label('Formats d’accompagnement'),
                                        Toggle::make('home_show_faq')->label('FAQ'),
                                        Toggle::make('home_show_blog')->label('Conseils & analyses (Blog)'),
                                        Toggle::make('home_show_video_service')->label('Pilier Vidéo / Motion (Accueil)'),
                                    ]),

                                Section::make('Textes clés de l’accueil')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('home_services_title')
                                            ->label('Titre section Services')
                                            ->columnSpanFull(),

                                        Textarea::make('home_services_lead')
                                            ->label('Introduction section Services')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        Textarea::make('home_zayn_quote')
                                            ->label('Citation bandeau Zayn LONDJI')
                                            ->rows(3)
                                            ->columnSpanFull(),

                                        TextInput::make('home_cta_badge')
                                            ->label('Badge CTA final')
                                            ->columnSpanFull(),

                                        TextInput::make('home_cta_title')
                                            ->label('Titre CTA final')
                                            ->columnSpanFull(),

                                        Textarea::make('home_cta_text')
                                            ->label('Texte encart droit CTA final')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Bannière & Footer')
                            ->icon(Heroicon::OutlinedMegaphone)
                            ->schema([
                                Section::make('Bannière d’annonce en haut du site')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('announcement_enabled')
                                            ->label('Afficher la bannière d’annonce')
                                            ->columnSpanFull(),

                                        TextInput::make('announcement_text')
                                            ->label('Message de la bannière')
                                            ->placeholder('ex. Nouvelle formation SEO & IA disponible — Offre de lancement'),

                                        TextInput::make('announcement_url')
                                            ->label('Lien de redirection (optionnel)')
                                            ->placeholder('/formations'),
                                    ]),

                                Section::make('Textes du pied de page')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('footer_headline_muted')
                                            ->label('Accroche ligne 1 (ton doux)')
                                            ->columnSpanFull(),

                                        TextInput::make('footer_headline_strong')
                                            ->label('Accroche ligne 2 (ton fort)')
                                            ->columnSpanFull(),

                                        TextInput::make('footer_role_label')
                                            ->label('Titre / Poste affiché sous votre nom'),
                                    ]),
                            ]),

                        Tab::make('Réseaux & Communauté')
                            ->icon(Heroicon::OutlinedGlobeAlt)
                            ->schema([
                                Section::make('Groupe WhatsApp & Communauté des membres')
                                    ->description('Ces liens sont rappelés automatiquement dans l’espace membre et à la fin de chaque formation.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('whatsapp_group_url')
                                            ->label('Lien du groupe WhatsApp (Communauté)')
                                            ->placeholder('https://chat.whatsapp.com/...')
                                            ->url()
                                            ->columnSpanFull(),

                                        TextInput::make('social_facebook')->label('Page Facebook')->url(),
                                        TextInput::make('social_linkedin')->label('LinkedIn')->url(),
                                        TextInput::make('social_youtube')->label('Chaîne YouTube')->url(),
                                        TextInput::make('social_instagram')->label('Instagram')->url(),
                                        TextInput::make('social_github')->label('GitHub')->url(),
                                        TextInput::make('social_x')->label('X (Twitter)')->url(),
                                    ]),
                            ]),

                        Tab::make('Commerce & Paiements')
                            ->icon(Heroicon::OutlinedCreditCard)
                            ->schema([
                                Section::make('Devises & Passerelles actives')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('default_currency')
                                            ->label('Devise affichée par défaut')
                                            ->options([
                                                'EUR' => 'Euro (EUR)',
                                                'XAF' => 'Franc CFA (XAF)',
                                            ])
                                            ->required(),

                                        TextInput::make('eur_to_xaf_rate')
                                            ->label('Taux indicatif 1 € → XAF')
                                            ->numeric()
                                            ->default(655),

                                        Toggle::make('gateway_paypal_enabled')->label('Activer PayPal (EUR)'),
                                        Toggle::make('gateway_stripe_enabled')->label('Activer Stripe (CB EUR)'),
                                        Toggle::make('gateway_mobile_money_enabled')->label('Activer Mobile Money (XAF)'),
                                        Toggle::make('gateway_manual_enabled')->label('Activer Paiement Manuel / Virement'),

                                        Textarea::make('manual_payment_instructions')
                                            ->label('Instructions de paiement manuel (virement / MoMo)')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Tab::make('Tracking, Pixels & Scripts')
                            ->icon(Heroicon::OutlinedChartBarSquare)
                            ->schema([
                                Section::make('Pilotage global du tracking')
                                    ->description('Activez ou suspendez l’ensemble des outils de mesure en un clic.')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('tracking_enabled')
                                            ->label('Activer le tracking sur le site'),

                                        Toggle::make('tracking_exclude_admins')
                                            ->label('Exclure les administrateurs connectés'),

                                        Toggle::make('tracking_only_production')
                                            ->label('Activer uniquement en production'),

                                        Toggle::make('tracking_exclude_private_routes')
                                            ->label('Exclure les routes privées (/connexion, /inscription, /mon-espace/*)')
                                            ->helperText('Désactive aussi les scripts personnalisés sur les pages privées (/admin/* est toujours exclu).'),
                                    ]),

                                Section::make('Outils natifs (collez simplement votre ID)')
                                    ->description('Chaque identifiant est validé automatiquement avant injection. Laissez vide pour désactiver un outil.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('tracking_clarity_id')
                                            ->label('Microsoft Clarity — Project ID')
                                            ->placeholder('ex. k9x8a7b6c5')
                                            ->regex('/^[A-Za-z0-9]{6,20}$/')
                                            ->helperText('Récupérable dans Clarity → Settings → Overview.'),

                                        TextInput::make('tracking_meta_pixel_id')
                                            ->label('Meta / Facebook Pixel — ID')
                                            ->placeholder('ex. 123456789012345')
                                            ->regex('/^[0-9]{8,20}$/')
                                            ->helperText('Chiffres uniquement (Gestionnaire d’événements Meta).'),

                                        TextInput::make('tracking_ga4_id')
                                            ->label('Google Analytics 4 — Measurement ID')
                                            ->placeholder('G-XXXXXXXXXX')
                                            ->regex('/^G-[A-Z0-9]{6,16}$/i'),

                                        TextInput::make('tracking_gtm_id')
                                            ->label('Google Tag Manager — Container ID')
                                            ->placeholder('GTM-XXXXXXX')
                                            ->regex('/^GTM-[A-Z0-9]{5,12}$/i'),

                                        TextInput::make('tracking_google_ads_id')
                                            ->label('Google Ads — Tag ID')
                                            ->placeholder('AW-123456789')
                                            ->regex('/^AW-[0-9]{6,15}$/i'),

                                        TextInput::make('tracking_tiktok_pixel_id')
                                            ->label('TikTok Pixel — ID')
                                            ->placeholder('ex. C1234567890ABCDE')
                                            ->regex('/^[A-Za-z0-9]{10,30}$/'),

                                        TextInput::make('tracking_linkedin_partner_id')
                                            ->label('LinkedIn Insight Tag — Partner ID')
                                            ->placeholder('ex. 1234567')
                                            ->regex('/^[0-9]{4,15}$/'),

                                        TextInput::make('tracking_hotjar_id')
                                            ->label('Hotjar — Site ID')
                                            ->placeholder('ex. 1234567')
                                            ->regex('/^[0-9]{5,12}$/'),

                                        TextInput::make('tracking_plausible_domain')
                                            ->label('Plausible Analytics — Domaine')
                                            ->placeholder('zaynlondji.com')
                                            ->regex('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/i'),

                                        TextInput::make('tracking_plausible_script_url')
                                            ->label('Plausible — URL du script HTTPS (optionnel)')
                                            ->placeholder('https://plausible.io/js/script.js')
                                            ->url()
                                            ->helperText('Laissez vide pour utiliser le script officiel Plausible.'),

                                        TextInput::make('tracking_umami_website_id')
                                            ->label('Umami Analytics — Website ID (UUID)')
                                            ->placeholder('ex. 123e4567-e89b-12d3-a456-426614174000')
                                            ->regex('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i')
                                            ->helperText('Compatible Umami Cloud ou instance auto-hébergée (ex. sur Coolify).'),

                                        TextInput::make('tracking_umami_script_url')
                                            ->label('Umami — URL du script HTTPS (optionnel)')
                                            ->placeholder('https://cloud.umami.is/script.js')
                                            ->url()
                                            ->helperText('URL HTTPS requise. Laissez vide pour Umami Cloud, ou indiquez votre instance (ex. https://analytics.zaynlondji.com/script.js).'),
                                    ]),

                                Section::make('Vérification de domaine (Search Console, Bing, Meta)')
                                    ->description('Toujours rendues dans <head>, même si le tracking est suspendu ou si vous êtes connecté en admin. Synchronisées avec le Centre SEO.')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('seo_google_verification')
                                            ->label('Google Search Console')
                                            ->placeholder('ex. abcdef123456...')
                                            ->helperText('Valeur content de google-site-verification.'),

                                        TextInput::make('seo_bing_verification')
                                            ->label('Bing Webmaster Tools')
                                            ->placeholder('ex. 123456ABCDEF...')
                                            ->helperText('Valeur content de msvalidate.01.'),

                                        TextInput::make('seo_meta_verification')
                                            ->label('Meta Domain Verification')
                                            ->placeholder('ex. 9x8y7z6w5v4u3t...')
                                            ->helperText('Valeur content de facebook-domain-verification.'),
                                    ]),

                                Section::make('Scripts personnalisés (autres outils : Matomo, Crisp, Brevo, Pinterest…)')
                                    ->description('Ces scripts respectent l’interrupteur global, l’exclusion admin, l’exclusion des routes privées et le mode production (/admin/* est toujours exclu).')
                                    ->schema([
                                        Textarea::make('head_scripts')
                                            ->label('Scripts dans <head>')
                                            ->rows(4)
                                            ->helperText('Balises <script>, <meta> ou <link> à charger dans l’en-tête.'),

                                        Textarea::make('body_start_scripts')
                                            ->label('Scripts juste après <body>')
                                            ->rows(3)
                                            ->helperText('Utile pour les balises <noscript> personnalisées.'),

                                        Textarea::make('body_end_scripts')
                                            ->label('Scripts avant </body>')
                                            ->rows(3)
                                            ->helperText('Utile pour les chats (Crisp, Tawk.to) ou widgets non bloquants.'),
                                    ]),

                                Section::make('Métadonnées SEO par défaut')
                                    ->description('Le pilotage SEO complet (sitemap, robots.txt, Schema.org, redirections) est disponible dans « Centre SEO ».')
                                    ->schema([
                                        TextInput::make('default_meta_title')
                                            ->label('Meta Title par défaut du site')
                                            ->maxLength(255),

                                        Textarea::make('default_meta_description')
                                            ->label('Meta Description par défaut')
                                            ->rows(3)
                                            ->maxLength(320),
                                    ]),
                            ]),
                        Tab::make('Confidentialité & légal')
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                Section::make('Informations légales à compléter')
                                    ->description('Ces informations alimentent les pages publiques. Remplacez chaque mention « à compléter » avant la mise en production.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('legal_publisher_name')->label('Éditeur')->required(),
                                        TextInput::make('legal_publisher_status')->label('Statut juridique')->required(),
                                        Textarea::make('legal_address')->label('Adresse professionnelle')->rows(2)->required(),
                                        Textarea::make('legal_host')->label('Hébergeur (nom, adresse, contact)')->rows(2)->required(),
                                    ]),
                                Section::make('Textes des pages publiques')
                                    ->description('Contenu en Markdown. Les pages Politique de confidentialité, Cookies et Mentions légales sont accessibles depuis le footer.')
                                    ->schema([
                                        Textarea::make('legal_privacy_content')->label('Politique de confidentialité')->rows(18)->required(),
                                        Textarea::make('legal_cookies_content')->label('Politique de cookies')->rows(12)->required(),
                                        Textarea::make('legal_notice_content')->label('Mentions légales')->rows(12)->required(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Enregistrer les paramètres')
                ->icon(Heroicon::OutlinedCheck)
                ->action('save'),

            Action::make('clearAllCache')
                ->label('Purger le cache')
                ->icon(Heroicon::OutlinedTrash)
                ->color('warning')
                ->requiresConfirmation()
                ->action('clearAllCache'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        SiteSetting::setMany($state, 'site');

        Notification::make()
            ->title('Paramètres du site enregistrés')
            ->body('Les modifications sont immédiatement actives sur le site.')
            ->success()
            ->send();
    }

    public function clearAllCache(): void
    {
        app(CacheMaintenanceService::class)->clearAll();

        Notification::make()
            ->title('Tous les caches ont été purgés')
            ->body('Les modifications de réglages, tracking et templates sont immédiatement visibles.')
            ->success()
            ->send();
    }
}
