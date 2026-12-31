<?php

namespace App\Livewire;

use App\Models\Proposal;
use Livewire\Component;

class ProposalBrickSelector extends Component
{
    public Proposal $proposal;

    /** @var list<int> */
    public array $selectedIndexes = [];

    public function mount(Proposal $proposal): void
    {
        $this->proposal = $proposal;

        foreach ($this->normalizedBricks() as $index => $brick) {
            $isOptional = filter_var($brick['is_optional'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $selectedByDefault = array_key_exists('selected_by_default', $brick)
                ? filter_var($brick['selected_by_default'], FILTER_VALIDATE_BOOLEAN)
                : true;

            if (! $isOptional || $selectedByDefault) {
                $this->selectedIndexes[] = $index;
            }
        }
    }

    public function toggleBrick(int $index): void
    {
        if (! $this->proposal->allow_brick_selection) {
            return;
        }

        $bricks = $this->normalizedBricks();
        if (! isset($bricks[$index])) {
            return;
        }

        $isOptional = filter_var($bricks[$index]['is_optional'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $isOptional) {
            return;
        }

        if (in_array($index, $this->selectedIndexes, true)) {
            $this->selectedIndexes = array_values(array_filter(
                $this->selectedIndexes,
                fn (int $selected): bool => $selected !== $index
            ));
        } else {
            $this->selectedIndexes[] = $index;
            sort($this->selectedIndexes);
        }

        $this->dispatch('proposal-bricks-updated', bricks: $this->selectedBrickTitles());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function normalizedBricks(): array
    {
        return array_values(array_filter((array) ($this->proposal->bricks ?? []), 'is_array'));
    }

    /**
     * @return list<string>
     */
    public function selectedBrickTitles(): array
    {
        $titles = [];
        foreach ($this->normalizedBricks() as $index => $brick) {
            if (! in_array($index, $this->selectedIndexes, true)) {
                continue;
            }
            $title = trim((string) ($brick['title'] ?? ''));
            if ($title !== '') {
                $titles[] = $title;
            }
        }

        return $titles;
    }

    public function hasOptionalBricks(): bool
    {
        if (! $this->proposal->allow_brick_selection) {
            return false;
        }

        foreach ($this->normalizedBricks() as $brick) {
            if (filter_var($brick['is_optional'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{
     *     count: int,
     *     core_xaf: int,
     *     core_eur: int,
     *     optional_xaf: int,
     *     optional_eur: int,
     *     total_xaf: int,
     *     total_eur: int,
     *     mode: string,
     *     has_pricing: bool
     * }
     */
    public function selectedSummary(): array
    {
        $coreXaf = 0;
        $coreEur = 0;
        $optionalXaf = 0;
        $optionalEur = 0;
        $count = 0;

        foreach ($this->normalizedBricks() as $index => $brick) {
            if (! in_array($index, $this->selectedIndexes, true)) {
                continue;
            }
            $count++;
            $isOptional = filter_var($brick['is_optional'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $xaf = (is_numeric($brick['price_xaf'] ?? null) && (float) $brick['price_xaf'] > 0) ? (int) $brick['price_xaf'] : 0;
            $eur = (is_numeric($brick['price_eur'] ?? null) && (float) $brick['price_eur'] > 0) ? (int) $brick['price_eur'] : 0;

            if ($isOptional) {
                $optionalXaf += $xaf;
                $optionalEur += $eur;
            } else {
                $coreXaf += $xaf;
                $coreEur += $eur;
            }
        }

        $totalXaf = $coreXaf + $optionalXaf;
        $totalEur = $coreEur + $optionalEur;

        if ($coreXaf === 0 && $coreEur === 0 && ($optionalXaf > 0 || $optionalEur > 0)) {
            $mode = 'options_only';
        } elseif ($totalXaf > 0 || $totalEur > 0) {
            $mode = 'cumulative';
        } else {
            $mode = 'none';
        }

        return [
            'count' => $count,
            'core_xaf' => $coreXaf,
            'core_eur' => $coreEur,
            'optional_xaf' => $optionalXaf,
            'optional_eur' => $optionalEur,
            'total_xaf' => $totalXaf,
            'total_eur' => $totalEur,
            'mode' => $mode,
            'has_pricing' => $mode !== 'none',
        ];
    }

    public function render()
    {
        return view('livewire.proposal-brick-selector', [
            'bricks' => $this->normalizedBricks(),
            'interactive' => $this->hasOptionalBricks(),
            'summary' => $this->selectedSummary(),
        ]);
    }
}
