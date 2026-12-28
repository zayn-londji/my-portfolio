<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPalService
{
    public function isConfigured(): bool
    {
        return filled(config('services.paypal.client_id'))
            && filled(config('services.paypal.client_secret'));
    }

    public function baseUrl(): string
    {
        return config('services.paypal.mode', 'sandbox') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    public function getAccessToken(): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('PayPal n’est pas encore configuré (PAYPAL_CLIENT_ID / PAYPAL_CLIENT_SECRET manquants dans .env).');
        }

        $cacheKey = 'paypal_oauth_token_'.config('services.paypal.mode', 'sandbox');

        return Cache::remember($cacheKey, now()->addMinutes(45), function (): string {
            $response = Http::asForm()
                ->withBasicAuth(
                    (string) config('services.paypal.client_id'),
                    (string) config('services.paypal.client_secret')
                )
                ->post($this->baseUrl().'/v1/oauth2/token', [
                    'grant_type' => 'client_credentials',
                ]);

            if (! $response->successful() || blank($response->json('access_token'))) {
                throw new RuntimeException('Impossible d’authentifier l’application PayPal : '.$response->body());
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * @return array{id: string, approve_url: string, raw: array}
     */
    public function createOrder(Order $order, string $returnUrl, string $cancelUrl): array
    {
        $token = $this->getAccessToken();
        $amountValue = number_format($order->amount / 100, 2, '.', '');
        $currency = strtoupper($order->currency ?: 'EUR');

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $order->reference,
                    'custom_id' => (string) $order->id,
                    'description' => mb_substr($order->productTitle(), 0, 120),
                    'amount' => [
                        'currency_code' => $currency,
                        'value' => $amountValue,
                    ],
                ],
            ],
            'payment_source' => [
                'paypal' => [
                    'experience_context' => [
                        'brand_name' => 'Zayn LONDJI',
                        'locale' => 'fr-FR',
                        'landing_page' => 'LOGIN',
                        'shipping_preference' => 'NO_SHIPPING',
                        'user_action' => 'PAY_NOW',
                        'return_url' => $returnUrl,
                        'cancel_url' => $cancelUrl,
                    ],
                ],
            ],
        ];

        $response = Http::withToken($token)
            ->acceptJson()
            ->post($this->baseUrl().'/v2/checkout/orders', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Erreur lors de la création de la commande PayPal : '.$response->body());
        }

        $json = $response->json();
        $approveUrl = collect($json['links'] ?? [])
            ->first(fn (array $link) => in_array($link['rel'] ?? '', ['payer-action', 'approve'], true))['href'] ?? null;

        if (blank($json['id'] ?? null) || blank($approveUrl)) {
            throw new RuntimeException('Réponse PayPal incomplète (lien de paiement introuvable).');
        }

        return [
            'id' => (string) $json['id'],
            'approve_url' => (string) $approveUrl,
            'raw' => $json,
        ];
    }

    public function captureOrder(string $paypalOrderId): array
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->acceptJson()
            ->withBody('{}', 'application/json')
            ->post($this->baseUrl()."/v2/checkout/orders/{$paypalOrderId}/capture");

        if (! $response->successful()) {
            throw new RuntimeException('Erreur lors de la capture du paiement PayPal : '.$response->body());
        }

        return $response->json();
    }
}
