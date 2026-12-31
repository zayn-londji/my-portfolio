<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProposalBrick extends Model
{
    public const CATEGORIES = [
        'fondations' => 'Fondations',
        'visibilite' => 'Visibilité & SEO',
        'acquisition' => 'Acquisition & Ads',
        'automatisation' => 'Tunnel & Automatisation',
        'contenu' => 'Contenu & Visuels',
    ];

    protected $fillable = [
        'slug',
        'title',
        'category',
        'badge_label',
        'typical_duration',
        'why_it_matters',
        'deliverables',
        'client_impact',
        'indicative_price_xaf',
        'indicative_price_eur',
        'default_questions',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'deliverables' => 'array',
            'default_questions' => 'array',
            'indicative_price_xaf' => 'integer',
            'indicative_price_eur' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $brick): void {
            if (blank($brick->slug)) {
                $brick->slug = Str::slug((string) $brick->title);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('title');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    /**
     * @return array<string, mixed>
     */
    public function toProposalBrickArray(): array
    {
        $deliverables = collect($this->deliverables ?? [])
            ->map(fn ($item) => is_array($item) ? (string) ($item['text'] ?? $item['label'] ?? '') : (string) $item)
            ->map(fn (string $text) => trim($text))
            ->filter()
            ->values()
            ->all();

        return [
            'source_brick_id' => $this->id,
            'title' => (string) $this->title,
            'badge_label' => (string) ($this->badge_label ?: $this->categoryLabel()),
            'typical_duration' => (string) ($this->typical_duration ?? ''),
            'why_it_matters' => (string) $this->why_it_matters,
            'deliverables' => $deliverables,
            'client_impact' => (string) ($this->client_impact ?? ''),
            'is_optional' => false,
            'selected_by_default' => true,
            'price_xaf' => $this->indicative_price_xaf,
            'price_eur' => $this->indicative_price_eur,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function normalizedDefaultQuestions(): array
    {
        $out = [];
        foreach ((array) ($this->default_questions ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $questionText = trim((string) ($row['question'] ?? ''));
            if ($questionText === '') {
                continue;
            }

            $out[] = [
                'id' => filled($row['id'] ?? null) ? (string) $row['id'] : (string) Str::uuid(),
                'question' => $questionText,
                'type' => in_array($row['type'] ?? '', ['yes_no_unsure', 'text'], true) ? $row['type'] : 'yes_no_unsure',
                'helper_text' => trim((string) ($row['helper_text'] ?? '')),
                'required' => (bool) ($row['required'] ?? false),
            ];
        }

        return $out;
    }
}
