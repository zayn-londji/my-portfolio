<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\UserAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class FulfillOrderService
{
    /**
     * Marks an order as paid and idempotently grants the buyer access to the purchased product.
     */
    public function fulfill(Order $order, ?string $gatewayReference = null, array $metadata = []): Order
    {
        return DB::transaction(function () use ($order, $gatewayReference, $metadata): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            $user = $order->user;

            if (! $user && filled($order->customer_email)) {
                $user = User::firstOrCreate(
                    ['email' => strtolower(trim($order->customer_email))],
                    [
                        'name' => $order->customer_name ?: 'Membre',
                        'password' => Hash::make(Str::random(24)),
                        'role' => 'member',
                        'is_admin' => false,
                    ]
                );
            }

            $mergedMetadata = array_merge($order->metadata ?? [], $metadata);

            $order->forceFill([
                'user_id' => $user?->id ?? $order->user_id,
                'status' => Order::STATUS_PAID,
                'paid_at' => $order->paid_at ?? now(),
                'gateway_reference' => $gatewayReference ?: $order->gateway_reference,
                'metadata' => $mergedMetadata ?: null,
            ])->save();

            if ($user) {
                UserAccess::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'accessable_type' => $order->orderable_type,
                        'accessable_id' => $order->orderable_id,
                    ],
                    [
                        'order_id' => $order->id,
                        'source' => $order->gateway === Order::GATEWAY_MANUAL ? 'manual' : 'order',
                        'granted_at' => now(),
                    ]
                );
            }

            return $order->fresh(['user', 'access']);
        });
    }
}
