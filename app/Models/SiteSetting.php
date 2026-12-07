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
            'site_tagline' => 'Fondateur de Hello SEM & SEM Hosting · Accompagnement international',
            'contact_email' => 'hello@zaynlondji.com',
            'whatsapp_number' => '',
            'booking_url' => '',
            'header_cta_label' => 'Discuter d’un projet',

            // Annonce & Footer
            'announcement_enabled' => '0',
            'announcement_text' => '',
            'announcement_url' => '',
            'footer_headline_muted' => 'Visibilité qui plafonne, outils dispersés, projet à structurer.',
            'footer_headline_strong' => 'Quel que soit votre blocage, résolvons-le.',
            'footer_role_label' => 'Stratège Digital & Fondateur',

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
            'default_meta_title' => 'Zayn LONDJI — Stratégie digitale, systèmes & IA',
            'default_meta_description' => 'Stratégie, acquisition SEO/SEA, outils métier sur mesure, automatisations IA et Motion Design. J’accompagne les organisations dans la construction d’un écosystème digital performant.',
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
