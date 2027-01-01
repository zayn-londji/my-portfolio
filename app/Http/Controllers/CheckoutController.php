<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Order;
use App\Models\Post;
use App\Services\FapshiService;
use App\Services\FulfillOrderService;
use App\Services\PayPalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function show(string $type, string $slug, PayPalService $paypal, FapshiService $fapshi): View|RedirectResponse
    {
        $product = $this->resolveProduct($type, $slug);

        // If already unlocked for logged-in member, send directly to content
        if (Auth::check() && Auth::user()->hasAccessTo($type, $product->id)) {
            return $this->redirectToProduct($type, $product, 'Vous avez déjà accès à ce contenu.');
        }

        // If free course, redirect to normal free flow
        if ($type === 'course' && $product->price_cents <= 0 && ($product->price_xaf ?? 0) <= 0) {
            return redirect()->route('courses.show', $product);
        }

        if ($type === 'post' && (! $product->is_premium || ($product->price_cents <= 0 && ($product->price_xaf ?? 0) <= 0))) {
            return redirect()->route('blog.show', $product);
        }

        $xafAmount = $this->resolveXafAmount($product);

        return view('pages.checkout.show', [
            'type' => $type,
            'product' => $product,
            'xafAmount' => $xafAmount,
            'paypalConfigured' => $paypal->isConfigured(),
            'paypalMode' => config('services.paypal.mode', 'sandbox'),
            'fapshiConfigured' => $fapshi->isConfigured(),
            'fapshiMode' => config('services.fapshi.mode', 'sandbox'),
        ]);
    }

    public function createPayPal(Request $request, PayPalService $paypal): RedirectResponse
    {
        if (Auth::check() && ! Auth::user()->is_admin && ! Auth::user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('warning', 'Confirmez votre adresse email avant de finaliser votre commande.');
        }

        $data = $request->validate([
            'type' => ['required', 'in:course,post'],
            'slug' => ['required', 'string'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160'],
        ]);

        $product = $this->resolveProduct($data['type'], $data['slug']);

        if ($product->price_cents <= 0) {
            return back()->withErrors(['payment' => 'Ce contenu ne nécessite pas de paiement en euros.']);
        }

        if (! $paypal->isConfigured()) {
            return back()->withErrors([
                'payment' => 'PayPal n’est pas encore activé (ajoutez PAYPAL_CLIENT_ID et PAYPAL_CLIENT_SECRET dans .env).',
            ]);
        }

        $order = Order::create([
            'user_id' => Auth::id(),
            'customer_name' => $data['customer_name'],
            'customer_email' => strtolower(trim($data['customer_email'])),
            'orderable_type' => $data['type'],
            'orderable_id' => $product->id,
            'amount' => $product->price_cents,
            'currency' => strtoupper(config('services.paypal.currency', 'EUR')),
            'gateway' => Order::GATEWAY_PAYPAL,
            'status' => Order::STATUS_PENDING,
        ]);

        try {
            $created = $paypal->createOrder(
                $order,
                route('checkout.paypal.return', ['order' => $order->reference]),
                route('checkout.paypal.cancel', ['order' => $order->reference]),
            );

            $order->update([
                'gateway_reference' => $created['id'],
            ]);

            return redirect()->away($created['approve_url']);
        } catch (Throwable $e) {
            $order->update([
                'status' => Order::STATUS_FAILED,
                'notes' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'payment' => 'Impossible d’initialiser le paiement PayPal pour le moment. Veuillez réessayer.',
            ])->withInput();
        }
    }

    public function handlePayPalReturn(
        Request $request,
        PayPalService $paypal,
        FulfillOrderService $fulfill
    ): RedirectResponse {
        $reference = (string) $request->query('order', '');
        $paypalOrderId = (string) $request->query('token', '');

        $order = Order::where('reference', $reference)->firstOrFail();
        $product = $order->product();

        if (! $product) {
            abort(404);
        }

        // Idempotent: already paid
        if ($order->isPaid()) {
            return $this->redirectToProduct($order->orderable_type, $product, 'Votre accès est déjà actif.');
        }

        $expectedPayPalOrderId = (string) $order->gateway_reference;
        abort_unless(
            filled($expectedPayPalOrderId)
            && filled($paypalOrderId)
            && hash_equals($expectedPayPalOrderId, $paypalOrderId),
            403
        );

        try {
            $captured = $paypal->captureOrder($paypalOrderId);
        } catch (Throwable $e) {
            $order->update([
                'status' => Order::STATUS_FAILED,
                'notes' => $e->getMessage(),
            ]);

            return redirect()
                ->route('checkout.show', ['type' => $order->orderable_type, 'slug' => $product->slug])
                ->withErrors(['payment' => 'Erreur lors de la validation du paiement PayPal.']);
        }

        if (($captured['status'] ?? null) !== 'COMPLETED') {
            $order->update([
                'status' => Order::STATUS_FAILED,
                'metadata' => ['paypal_capture' => $captured],
            ]);

            return redirect()
                ->route('checkout.show', ['type' => $order->orderable_type, 'slug' => $product->slug])
                ->withErrors(['payment' => 'Le paiement PayPal n’a pas pu être confirmé.']);
        }

        $purchaseUnit = $captured['purchase_units'][0] ?? [];
        $capture = $purchaseUnit['payments']['captures'][0] ?? [];
        $captureAmount = $capture['amount'] ?? $purchaseUnit['amount'] ?? null;
        $captureCurrency = strtoupper((string) ($captureAmount['currency_code'] ?? ''));
        $expectedCurrency = strtoupper($order->currency);
        $expectedAmount = number_format($order->amount / 100, 2, '.', '');
        $captureAmountValue = (string) ($captureAmount['value'] ?? '');

        $matchesOrder =
            (string) ($purchaseUnit['reference_id'] ?? '') === $order->reference
            && (string) ($purchaseUnit['custom_id'] ?? '') === (string) $order->id
            && $captureCurrency === $expectedCurrency
            && $captureAmountValue === $expectedAmount;

        abort_unless($matchesOrder, 403);

        try {
            $payerEmail = $captured['payer']['email_address'] ?? null;
            $transactionId = $capture['id'] ?? $paypalOrderId;

            $order = $fulfill->fulfill($order, (string) $transactionId, [
                'paypal_order_id' => $paypalOrderId,
                'paypal_payer_email' => $payerEmail,
                'paypal_status' => $captured['status'],
            ]);

            if (! Auth::check() && $order->user) {
                Auth::login($order->user);
            }

            return $this->redirectToProduct(
                $order->orderable_type,
                $product,
                'Paiement confirmé ! Votre accès a été débloqué instantanément.'
            );
        } catch (Throwable $e) {
            $order->update([
                'status' => Order::STATUS_FAILED,
                'notes' => $e->getMessage(),
            ]);

            return redirect()
                ->route('checkout.show', ['type' => $order->orderable_type, 'slug' => $product->slug])
                ->withErrors(['payment' => 'Erreur lors de la validation du paiement PayPal.']);
        }
    }

    public function handlePayPalCancel(Request $request): RedirectResponse
    {
        $reference = (string) $request->query('order', '');
        $order = Order::where('reference', $reference)->first();

        if ($order && $order->status === Order::STATUS_PENDING) {
            $order->update(['status' => Order::STATUS_CANCELLED]);
        }

        $product = $order?->product();

        if ($order && $product) {
            return redirect()
                ->route('checkout.show', ['type' => $order->orderable_type, 'slug' => $product->slug])
                ->with('status', 'Paiement annulé. Vous pouvez reprendre votre commande à tout moment.');
        }

        return redirect()->route('home');
    }

    public function createFapshi(Request $request, FapshiService $fapshi): RedirectResponse
    {
        if (Auth::check() && ! Auth::user()->is_admin && ! Auth::user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('warning', 'Confirmez votre adresse email avant de finaliser votre commande.');
        }

        $data = $request->validate([
            'type' => ['required', 'in:course,post'],
            'slug' => ['required', 'string'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160'],
        ]);

        $product = $this->resolveProduct($data['type'], $data['slug']);
        $xafAmount = $this->resolveXafAmount($product);

        if ($xafAmount < 100) {
            return back()->withErrors(['payment' => 'Ce contenu ne nécessite pas de paiement Mobile Money.']);
        }

        if (! $fapshi->isConfigured()) {
            return back()->withErrors([
                'payment' => 'Fapshi n’est pas encore activé (ajoutez FAPSHI_API_USER et FAPSHI_API_KEY dans .env).',
            ])->withInput();
        }

        $order = Order::create([
            'user_id' => Auth::id(),
            'customer_name' => $data['customer_name'],
            'customer_email' => strtolower(trim($data['customer_email'])),
            'orderable_type' => $data['type'],
            'orderable_id' => $product->id,
            'amount' => $xafAmount,
            'currency' => 'XAF',
            'gateway' => Order::GATEWAY_MOBILE_MONEY,
            'status' => Order::STATUS_PENDING,
            'metadata' => ['provider' => 'fapshi'],
        ]);

        try {
            $initiated = $fapshi->initiatePay(
                $order,
                route('checkout.fapshi.return', ['order' => $order->reference]),
            );

            $order->update([
                'gateway_reference' => $initiated['trans_id'],
            ]);

            return redirect()->away($initiated['link']);
        } catch (Throwable $e) {
            $order->update([
                'status' => Order::STATUS_FAILED,
                'notes' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'payment' => 'Impossible d’initialiser le paiement Fapshi pour le moment. Veuillez réessayer.',
            ])->withInput();
        }
    }

    public function handleFapshiReturn(
        Request $request,
        FapshiService $fapshi,
        FulfillOrderService $fulfill
    ): RedirectResponse {
        $reference = (string) $request->query('order', '');
        $transId = (string) $request->query('transId', '');

        $order = Order::where('reference', $reference)->firstOrFail();
        $product = $order->product();

        if (! $product) {
            abort(404);
        }

        if ($order->isPaid()) {
            return $this->redirectToProduct($order->orderable_type, $product, 'Votre accès est déjà actif.');
        }

        $verifyId = $transId ?: (string) $order->gateway_reference;

        try {
            $statusData = $fapshi->paymentStatus($verifyId);
            $state = strtoupper((string) ($statusData['status'] ?? ''));

            if ($state === 'SUCCESSFUL') {
                $order = $fulfill->fulfill($order, $verifyId, [
                    'provider' => 'fapshi',
                    'fapshi_status' => $state,
                    'fapshi_medium' => $statusData['medium'] ?? null,
                ]);

                if (! Auth::check() && $order->user) {
                    Auth::login($order->user);
                }

                return $this->redirectToProduct(
                    $order->orderable_type,
                    $product,
                    'Paiement Mobile Money confirmé ! Votre accès est débloqué.'
                );
            }

            if (in_array($state, ['FAILED', 'EXPIRED'], true)) {
                $order->update([
                    'status' => Order::STATUS_FAILED,
                    'metadata' => array_merge($order->metadata ?? [], ['fapshi_status' => $state]),
                ]);

                return redirect()
                    ->route('checkout.show', ['type' => $order->orderable_type, 'slug' => $product->slug])
                    ->withErrors(['payment' => 'Le paiement Mobile Money a échoué ou expiré. Vous pouvez réessayer.']);
            }

            return redirect()
                ->route('checkout.show', ['type' => $order->orderable_type, 'slug' => $product->slug])
                ->with('status', 'Votre paiement Mobile Money est en cours de validation. Votre accès sera débloqué dès confirmation.');
        } catch (Throwable $e) {
            return redirect()
                ->route('checkout.show', ['type' => $order->orderable_type, 'slug' => $product->slug])
                ->withErrors(['payment' => 'Impossible de vérifier le statut Fapshi pour le moment.']);
        }
    }

    public function handleFapshiWebhook(
        Request $request,
        FapshiService $fapshi,
        FulfillOrderService $fulfill
    ): JsonResponse {
        $transId = (string) $request->input('transId', '');
        $externalId = (string) $request->input('externalId', '');

        if ($transId === '' && $externalId === '') {
            return response()->json(['message' => 'Payload invalide.'], 422);
        }

        $order = Order::query()
            ->when($externalId !== '', fn ($q) => $q->where('reference', $externalId))
            ->when($externalId === '' && $transId !== '', fn ($q) => $q->where('gateway_reference', $transId))
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Commande introuvable.'], 404);
        }

        if ($order->isPaid()) {
            return response()->json(['message' => 'Déjà traitée.']);
        }

        $verifyId = $transId ?: (string) $order->gateway_reference;
        $statusData = $fapshi->paymentStatus($verifyId);
        $state = strtoupper((string) ($statusData['status'] ?? ''));

        if ($state === 'SUCCESSFUL') {
            $fulfill->fulfill($order, $verifyId, [
                'provider' => 'fapshi',
                'fapshi_status' => $state,
                'fapshi_medium' => $statusData['medium'] ?? null,
                'confirmed_via' => 'webhook',
            ]);
        } elseif (in_array($state, ['FAILED', 'EXPIRED'], true)) {
            $order->update([
                'status' => Order::STATUS_FAILED,
                'metadata' => array_merge($order->metadata ?? [], ['fapshi_status' => $state]),
            ]);
        }

        return response()->json(['status' => 'ok', 'state' => $state]);
    }

    private function resolveXafAmount(Course|Post $product): int
    {
        if (($product->price_xaf ?? 0) >= 100) {
            return (int) $product->price_xaf;
        }

        if ($product->price_cents <= 0) {
            return 0;
        }

        $rate = max(1, (int) config('services.fapshi.eur_to_xaf_rate', 655));
        $raw = (int) round(($product->price_cents / 100) * $rate);

        return (int) (ceil($raw / 100) * 100);
    }

    private function resolveProduct(string $type, string $slug): Course|Post
    {
        return match ($type) {
            'course' => Course::published()->where('slug', $slug)->firstOrFail(),
            'post' => Post::published()->where('slug', $slug)->firstOrFail(),
            default => abort(404),
        };
    }

    private function redirectToProduct(string $type, Course|Post $product, string $message): RedirectResponse
    {
        if ($type === 'course') {
            return redirect()->route('member.courses.learn', $product)->with('status', $message);
        }

        return redirect()->route('blog.show', $product)->with('status', $message);
    }
}
