<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAccess extends Model
{
    protected $fillable = [
        'user_id',
        'accessable_type',
        'accessable_id',
        'order_id',
        'source',
        'granted_at',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function productTitle(): string
    {
        return match ($this->accessable_type) {
            'course' => Course::find($this->accessable_id)?->title ?? 'Formation #'.$this->accessable_id,
            'post' => Post::find($this->accessable_id)?->title ?? 'Article #'.$this->accessable_id,
            default => ucfirst($this->accessable_type).' #'.$this->accessable_id,
        };
    }
}
