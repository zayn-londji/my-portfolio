<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FapshiService
{
    public function isConfigured(): bool
    {
        return filled(config('services.fapshi.api_user'))
            && filled(config('services.fapshi.api_key'));
    }

    public function baseUrl(): string
    {
        return config('services.fapshi.mode', 'sandbox') === 'live'
            ? 'https://live.fapshi.com'
            : 'https://sandbox.fapshi.com';
    }

    /**
     * @return array{trans_id: string, link: string, raw: array}
     */
    public function initiatePay(Order $order, string $redirectUrl): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Fapshi n’est pas encore configuré (FAPSHI_API_USER / FAPSHI_API_KEY manquants dans .env).');
        }

        if ($order->amount < 100) {
            throw new RuntimeException('Le montant minimum pour un paiement Fapshi est de 100 FCFA.');
        }

        $payload = [
            'amount' => (int) $order->amount,
            'email' => $order->customer_email,
            'redirectUrl' => $redirectUrl,
            'userId' => (string) ($order->user_id ?: $order->customer_email),
            'externalId' => $order->reference,
            'message' => mb_substr('Commande Zayn LONDJI : '.$order->productTitle(), 0, 120),
        ];

        $response = Http::withHeaders([
            'apiuser' => (string) config('services.fapshi.api_user'),
            'apikey' => (string) config('services.fapshi.api_key'),
        ])
            ->acceptJson()
            ->post($this->baseUrl().'/initiate-pay', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Erreur Fapshi lors de l’initialisation du paiement : '.$response->body());
        }

        $json = $response->json();
        $transId = (string) ($json['transId'] ?? '');
        $link = (string) ($json['link'] ?? '');

        if ($transId === '' || $link === '') {
            throw new RuntimeException('Réponse Fapshi incomplète (transId ou lien manquant).');
        }

        return [
            'trans_id' => $transId,
            'link' => $link,
            'raw' => $json,
        ];
    }

    public function paymentStatus(string $transId): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Fapshi n’est pas encore configuré.');
        }

        $response = Http::withHeaders([
            'apiuser' => (string) config('services.fapshi.api_user'),
            'apikey' => (string) config('services.fapshi.api_key'),
        ])
            ->acceptJson()
            ->get($this->baseUrl()."/payment-status/{$transId}");

        if (! $response->successful()) {
            throw new RuntimeException('Erreur Fapshi lors de la vérification du statut : '.$response->body());
        }

        return $response->json();
    }
}
