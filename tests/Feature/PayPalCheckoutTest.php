<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\Post;
use App\Models\User;
use App\Models\UserAccess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalCheckoutTest extends TestCase
{
    public function test_checkout_page_renders_for_paid_course_and_premium_post(): void
    {
        $course = Course::published()->where('price_cents', '>', 0)->firstOrFail();
        $this->get(route('checkout.show', ['type' => 'course', 'slug' => $course->slug]))
            ->assertOk()
            ->assertSee($course->title)
            ->assertSee('PayPal Business');

        $post = Post::published()->where('is_premium', true)->where('price_cents', '>', 0)->firstOrFail();
        $this->get(route('checkout.show', ['type' => 'post', 'slug' => $post->slug]))
            ->assertOk()
            ->assertSee($post->title);
    }

    public function test_paypal_checkout_creates_order_and_unlocks_access_on_return(): void
    {
        $post = Post::published()->where('is_premium', true)->where('price_cents', '>', 0)->firstOrFail();
        $expectedAmount = number_format($post->price_cents / 100, 2, '.', '');

        config([
            'services.paypal.mode' => 'sandbox',
            'services.paypal.client_id' => 'test-client-id',
            'services.paypal.client_secret' => 'test-client-secret',
            'services.paypal.currency' => 'EUR',
        ]);
        Cache::forget('paypal_oauth_token_sandbox');

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PAYPAL-ORD-12345',
                'status' => 'PAYER_ACTION_REQUIRED',
                'links' => [
                    ['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORD-12345'],
                ],
            ], 201),
        ]);

        $buyerEmail = 'paypal.test.'.uniqid().'@example.com';

        $createResponse = $this->post(route('checkout.paypal.create'), [
            'type' => 'post',
            'slug' => $post->slug,
            'customer_name' => 'Test Buyer',
            'customer_email' => $buyerEmail,
        ]);

        $createResponse->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORD-12345');

        $order = Order::where('customer_email', $buyerEmail)->latest('id')->firstOrFail();
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame('PAYPAL-ORD-12345', $order->gateway_reference);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL-ORD-12345/capture' => Http::response([
                'id' => 'PAYPAL-ORD-12345',
                'status' => 'COMPLETED',
                'payer' => ['email_address' => 'buyer.paypal@example.com'],
                'purchase_units' => [
                    [
                        'reference_id' => $order->reference,
                        'custom_id' => (string) $order->id,
                        'payments' => [
                            'captures' => [
                                [
                                    'id' => 'CAPTURE-99999',
                                    'status' => 'COMPLETED',
                                    'amount' => ['currency_code' => 'EUR', 'value' => $expectedAmount],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $returnResponse = $this->get(route('checkout.paypal.return', [
            'order' => $order->reference,
            'token' => 'PAYPAL-ORD-12345',
        ]));

        $returnResponse->assertRedirect(route('blog.show', $post));

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('CAPTURE-99999', $order->gateway_reference);

        $buyer = User::where('email', $buyerEmail)->firstOrFail();
        $this->assertTrue($buyer->hasAccessTo('post', $post->id));

        // Cleanup test records
        UserAccess::where('user_id', $buyer->id)->delete();
        $order->delete();
        $buyer->delete();
    }

    public function test_paypal_return_rejects_a_token_from_another_order(): void
    {
        $post = Post::published()->where('is_premium', true)->where('price_cents', '>', 0)->firstOrFail();
        $order = Order::create([
            'customer_name' => 'Test Buyer',
            'customer_email' => 'paypal-mismatch@example.com',
            'orderable_type' => 'post',
            'orderable_id' => $post->id,
            'amount' => $post->price_cents,
            'currency' => 'EUR',
            'gateway' => Order::GATEWAY_PAYPAL,
            'status' => Order::STATUS_PENDING,
            'gateway_reference' => 'PAYPAL-EXPECTED-ORDER',
        ]);

        $this->get(route('checkout.paypal.return', [
            'order' => $order->reference,
            'token' => 'PAYPAL-DIFFERENT-ORDER',
        ]))->assertForbidden();

        $order->refresh();
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertFalse(UserAccess::where('accessable_type', 'post')
            ->where('accessable_id', $post->id)
            ->whereHas('user', fn ($query) => $query->where('email', 'paypal-mismatch@example.com'))
            ->exists());

        $order->delete();
    }
}
