<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'name',
        'email',
        'organization',
        'service_pillar',
        'budget_range',
        'message',
        'status',
    ];
}
