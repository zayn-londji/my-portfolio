<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_CANCELLED = 'cancelled';

    public const GATEWAY_PAYPAL = 'paypal';

    public const GATEWAY_STRIPE = 'stripe';

    public const GATEWAY_MOBILE_MONEY = 'mobile_money';

    public const GATEWAY_MANUAL = 'manual';

    protected $fillable = [
        'reference',
        'user_id',
        'customer_name',
        'customer_email',
        'orderable_type',
        'orderable_id',
        'amount',
        'currency',
        'gateway',
        'gateway_reference',
        'status',
        'paid_at',
        'notes',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (blank($order->reference)) {
                $order->reference = self::generateReference();
            }
        });
    }

    public static function generateReference(): string
    {
        return 'ZL-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function access(): HasOne
    {
        return $this->hasOne(UserAccess::class);
    }

    public function product(): Course|Post|null
    {
        return match ($this->orderable_type) {
            'course' => Course::find($this->orderable_id),
            'post' => Post::find($this->orderable_id),
            default => null,
        };
    }

    public function productTitle(): string
    {
        return $this->product()?->title ?? ucfirst($this->orderable_type).' #'.$this->orderable_id;
    }

    public function formattedAmount(): string
    {
        if (strtoupper($this->currency) === 'XAF') {
            return number_format($this->amount, 0, ',', ' ').' FCFA';
        }

        return number_format($this->amount / 100, 2, ',', ' ').' €';
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
