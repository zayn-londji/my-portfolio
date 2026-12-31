<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ProposalTemplate extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'sector_label',
        'description',
        'default_hero_title',
        'default_hero_subtitle',
        'default_intro_message',
        'default_context',
        'default_goals',
        'default_reframing',
        'default_brick_ids',
        'default_roadmap',
        'default_case_study_ids',
        'default_questions',
        'default_budget_options',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'default_goals' => 'array',
            'default_reframing' => 'array',
            'default_brick_ids' => 'array',
            'default_roadmap' => 'array',
            'default_case_study_ids' => 'array',
            'default_questions' => 'array',
            'default_budget_options' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $template): void {
            if (blank($template->slug)) {
                $template->slug = Str::slug((string) $template->name);
            }
        });
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'template_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Build a complete form payload ready to hydrate ProposalForm.
     *
     * @return array<string, mixed>
     */
    public function buildFormPayload(): array
    {
        $brickIds = collect($this->default_brick_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        $bricksById = $brickIds->isNotEmpty()
            ? ProposalBrick::query()->whereIn('id', $brickIds)->get()->keyBy('id')
            : collect();

        $bricks = [];
        $mergedQuestions = [];
        $seenQuestions = [];

        $pushQuestion = function (array $q) use (&$mergedQuestions, &$seenQuestions): void {
            $questionText = trim((string) ($q['question'] ?? ''));
            if ($questionText === '') {
                return;
            }
            $fingerprint = mb_strtolower(preg_replace('/\s+/u', ' ', $questionText) ?? $questionText);
            if (isset($seenQuestions[$fingerprint])) {
                return;
            }
            $seenQuestions[$fingerprint] = true;
            $mergedQuestions[] = [
                'id' => filled($q['id'] ?? null) ? (string) $q['id'] : (string) Str::uuid(),
                'question' => $questionText,
                'type' => in_array($q['type'] ?? '', ['yes_no_unsure', 'text'], true) ? $q['type'] : 'yes_no_unsure',
                'helper_text' => trim((string) ($q['helper_text'] ?? '')),
                'required' => (bool) ($q['required'] ?? false),
            ];
        };

        foreach ((array) ($this->default_questions ?? []) as $q) {
            if (is_array($q)) {
                $pushQuestion($q);
            }
        }

        foreach ($brickIds as $id) {
            /** @var ProposalBrick|null $brick */
            $brick = $bricksById->get($id);
            if (! $brick) {
                continue;
            }
            $bricks[] = $brick->toProposalBrickArray();
            foreach ($brick->normalizedDefaultQuestions() as $q) {
                $pushQuestion($q);
            }
        }

        $reframing = is_array($this->default_reframing) ? $this->default_reframing : [];

        $validCaseStudyIds = collect($this->default_case_study_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        $caseStudyIds = $validCaseStudyIds->isNotEmpty()
            ? CaseStudy::query()->whereIn('id', $validCaseStudyIds)->pluck('id')->all()
            : [];

        $normalizeStringList = static function (mixed $items): array {
            return collect(is_array($items) ? $items : [])
                ->map(fn ($item) => is_array($item) ? (string) ($item['text'] ?? $item['label'] ?? '') : (string) $item)
                ->map(fn (string $text) => trim($text))
                ->filter()
                ->values()
                ->all();
        };

        return [
            'sector' => (string) $this->sector_label,
            'title' => (string) ($this->default_hero_title ?: 'Plan d’action stratégique — '.$this->sector_label),
            'hero_subtitle' => (string) ($this->default_hero_subtitle ?? ''),
            'intro_message' => (string) ($this->default_intro_message ?? ''),
            'understood_context' => (string) ($this->default_context ?? ''),
            'understood_goals' => $normalizeStringList($this->default_goals),
            'show_reframing' => ! empty($reframing),
            'reframing_title' => (string) ($reframing['title'] ?? 'Pourquoi poser les fondations avant d’accélérer'),
            'reframing_before_title' => (string) ($reframing['before_title'] ?? 'Approche réflexe (sans fondations)'),
            'reframing_before_points' => $normalizeStringList($reframing['before_points'] ?? []),
            'reframing_after_title' => (string) ($reframing['after_title'] ?? 'Approche structurée recommandée'),
            'reframing_after_points' => $normalizeStringList($reframing['after_points'] ?? []),
            'reframing_takeaway' => (string) ($reframing['takeaway'] ?? ''),
            'bricks' => $bricks,
            'show_roadmap' => ! empty($this->default_roadmap),
            'roadmap_title' => 'Feuille de route proposée',
            'roadmap_phases' => array_values(array_filter(is_array($this->default_roadmap) ? $this->default_roadmap : [], 'is_array')),
            'caseStudies' => $caseStudyIds,
            'show_questions' => ! empty($mergedQuestions),
            'questions' => $mergedQuestions,
            'show_budget' => ! empty($this->default_budget_options),
            'budget_options' => array_values(array_filter(is_array($this->default_budget_options) ? $this->default_budget_options : [], 'is_array')),
        ];
    }
}
