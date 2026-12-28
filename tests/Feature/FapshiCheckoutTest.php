<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Models\UserAccess;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FapshiCheckoutTest extends TestCase
{
    public function test_fapshi_checkout_initiates_payment_and_unlocks_course_on_return(): void
    {
        config([
            'services.fapshi.mode' => 'sandbox',
            'services.fapshi.api_user' => 'test-user',
            'services.fapshi.api_key' => 'test-key',
            'services.fapshi.eur_to_xaf_rate' => 655,
        ]);

        Http::fake([
            'https://sandbox.fapshi.com/initiate-pay' => Http::response([
                'transId' => 'FAPSHI-TX-777',
                'link' => 'https://checkout.fapshi.com/pay/FAPSHI-TX-777',
                'dateInitiated' => now()->toIso8601String(),
            ], 200),
            'https://sandbox.fapshi.com/payment-status/FAPSHI-TX-777' => Http::response([
                'transId' => 'FAPSHI-TX-777',
                'status' => 'SUCCESSFUL',
                'medium' => 'mobile money',
                'amount' => 98000,
            ], 200),
        ]);

        $course = Course::published()->where('price_cents', '>', 0)->firstOrFail();
        $buyerEmail = 'fapshi.test.'.uniqid().'@example.com';

        $createResponse = $this->post(route('checkout.fapshi.create'), [
            'type' => 'course',
            'slug' => $course->slug,
            'customer_name' => 'Acheteur MoMo',
            'customer_email' => $buyerEmail,
        ]);

        $createResponse->assertRedirect('https://checkout.fapshi.com/pay/FAPSHI-TX-777');

        $order = Order::where('customer_email', $buyerEmail)->latest('id')->firstOrFail();
        $this->assertSame(Order::GATEWAY_MOBILE_MONEY, $order->gateway);
        $this->assertSame('XAF', $order->currency);
        $this->assertSame('FAPSHI-TX-777', $order->gateway_reference);

        $returnResponse = $this->get(route('checkout.fapshi.return', [
            'order' => $order->reference,
            'transId' => 'FAPSHI-TX-777',
        ]));

        $returnResponse->assertRedirect(route('member.courses.learn', $course));

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);

        $buyer = User::where('email', $buyerEmail)->firstOrFail();
        $this->assertTrue($buyer->hasAccessTo('course', $course->id));

        // Cleanup
        UserAccess::where('user_id', $buyer->id)->delete();
        $order->delete();
        $buyer->delete();
    }

    public function test_fapshi_webhook_verifies_status_and_fulfills_order(): void
    {
        config([
            'services.fapshi.mode' => 'sandbox',
            'services.fapshi.api_user' => 'test-user',
            'services.fapshi.api_key' => 'test-key',
        ]);

        Http::fake([
            'https://sandbox.fapshi.com/payment-status/FAPSHI-WH-888' => Http::response([
                'transId' => 'FAPSHI-WH-888',
                'status' => 'SUCCESSFUL',
                'medium' => 'orange money',
            ], 200),
        ]);

        $course = Course::published()->where('price_cents', '>', 0)->firstOrFail();
        $buyerEmail = 'fapshi.wh.'.uniqid().'@example.com';

        $order = Order::create([
            'customer_name' => 'Webhook Buyer',
            'customer_email' => $buyerEmail,
            'orderable_type' => 'course',
            'orderable_id' => $course->id,
            'amount' => 50000,
            'currency' => 'XAF',
            'gateway' => Order::GATEWAY_MOBILE_MONEY,
            'gateway_reference' => 'FAPSHI-WH-888',
            'status' => Order::STATUS_PENDING,
        ]);

        $this->postJson('/api/webhooks/fapshi', [
            'transId' => 'FAPSHI-WH-888',
            'externalId' => $order->reference,
            'status' => 'SUCCESSFUL',
        ])->assertOk()->assertJsonPath('state', 'SUCCESSFUL');

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);

        $buyer = User::where('email', $buyerEmail)->firstOrFail();
        $this->assertTrue($buyer->hasAccessTo('course', $course->id));

        // Cleanup
        UserAccess::where('user_id', $buyer->id)->delete();
        $order->delete();
        $buyer->delete();
    }
}
