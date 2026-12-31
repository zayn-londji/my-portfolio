<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProposalProof extends Model
{
    public const CATEGORIES = [
        'seo_serp' => 'Capture SEO / SERP',
        'ads_campaign' => 'Campagne Ads (Meta / Google)',
        'flyer_visual' => 'Flyer & Visuel',
        'ai_video' => 'Vidéo IA / Motion',
        'website_mockup' => 'Site & Maquette',
        'other' => 'Autre preuve',
    ];

    public const ASPECTS = [
        'auto' => 'Automatique (image entière)',
        '16:9' => 'Paysage (16:9)',
        '9:16' => 'Vertical / Reels (9:16)',
    ];

    protected $fillable = [
        'title',
        'category',
        'result_label',
        'context',
        'image',
        'video_url',
        'video_path',
        'media_aspect',
        'external_url',
        'caption',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('title');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Preuve';
    }

    public function hasVideo(): bool
    {
        return filled($this->video_url) || filled($this->video_path);
    }

    /**
     * Snapshot ready to be inserted into proposals.custom_proofs.
     *
     * @return array<string, mixed>
     */
    public function toProposalProofArray(): array
    {
        return [
            'source_proof_id' => $this->id,
            'category' => (string) ($this->category ?: 'other'),
            'title' => (string) $this->title,
            'result_label' => (string) ($this->result_label ?? ''),
            'context' => (string) ($this->context ?? ''),
            'image' => $this->image,
            'video_url' => (string) ($this->video_url ?? ''),
            'video_path' => $this->video_path,
            'media_aspect' => (string) ($this->media_aspect ?: 'auto'),
            'external_url' => (string) ($this->external_url ?? ''),
            'caption' => (string) ($this->caption ?? ''),
        ];
    }
}
