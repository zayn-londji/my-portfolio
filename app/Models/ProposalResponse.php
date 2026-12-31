<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalResponse extends Model
{
    protected $fillable = [
        'proposal_id',
        'respondent_name',
        'selected_budget_option',
        'selected_bricks',
        'answers',
        'free_comment',
        'ip_hash',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'selected_bricks' => 'array',
            'answers' => 'array',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'oui' => 'Oui',
            'non' => 'Non',
            'a_verifier' => 'À vérifier',
            default => 'Non renseigné',
        };
    }
}
