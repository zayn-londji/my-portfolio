<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'proposal_id',
        'visitor_key',
        'event_type',
        'device_type',
        'browser',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function eventLabel(): string
    {
        return match ($this->event_type) {
            'opened' => 'Proposition consultée',
            'unlocked' => 'Code d’accès validé',
            'case_study_clicked' => 'Étude de cas ouverte',
            'response_submitted' => 'Cadrage envoyé',
            'pdf_downloaded' => 'PDF téléchargé',
            'whatsapp_clicked' => 'Clic WhatsApp',
            'booking_clicked' => 'Clic réserver un appel',
            default => ucfirst(str_replace('_', ' ', (string) $this->event_type)),
        };
    }

    public function badgeClass(): string
    {
        return match ($this->event_type) {
            'opened' => 'bg-blue-100 text-blue-800',
            'unlocked' => 'bg-sky-100 text-sky-800',
            'response_submitted', 'pdf_downloaded' => 'bg-emerald-100 text-emerald-800',
            'whatsapp_clicked' => 'bg-green-100 text-green-800',
            'booking_clicked' => 'bg-indigo-100 text-indigo-800',
            'case_study_clicked' => 'bg-amber-100 text-amber-900',
            default => 'bg-slate-100 text-slate-700',
        };
    }
}
