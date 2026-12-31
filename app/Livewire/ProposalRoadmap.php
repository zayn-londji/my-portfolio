<?php

namespace App\Livewire;

use App\Models\Proposal;
use Livewire\Attributes\On;
use Livewire\Component;

class ProposalRoadmap extends Component
{
    public Proposal $proposal;

    /** @var list<string> */
    public array $selectedBricks = [];

    public function mount(Proposal $proposal): void
    {
        $this->proposal = $proposal;
        $this->selectedBricks = $proposal->allow_brick_selection
            ? $proposal->defaultSelectedBrickTitles()
            : [];
    }

    /**
     * @param  list<string>  $bricks
     */
    #[On('proposal-bricks-updated')]
    public function onBricksUpdated(array $bricks = []): void
    {
        $this->selectedBricks = array_values(array_filter(array_map('strval', $bricks)));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function visiblePhases(): array
    {
        $rawPhases = array_values(array_filter((array) ($this->proposal->roadmap_phases ?? []), 'is_array'));
        $selectedNormalized = array_map(
            fn (string $title): string => mb_strtolower(preg_replace('/\s+/u', ' ', trim($title)) ?? trim($title)),
            $this->selectedBricks
        );

        $visible = [];
        foreach ($rawPhases as $phase) {
            $linkedBrick = trim((string) ($phase['linked_brick'] ?? ''));

            if ($linkedBrick === '') {
                $phase['is_conditional'] = false;
                $visible[] = $phase;

                continue;
            }

            if (! $this->proposal->allow_brick_selection) {
                continue;
            }

            $normalizedLink = mb_strtolower(preg_replace('/\s+/u', ' ', $linkedBrick) ?? $linkedBrick);
            if (in_array($normalizedLink, $selectedNormalized, true)) {
                $phase['is_conditional'] = true;
                $visible[] = $phase;
            }
        }

        return $visible;
    }

    public function render()
    {
        $phases = $this->visiblePhases();
        $hasConditional = collect($phases)->contains(fn (array $p): bool => (bool) ($p['is_conditional'] ?? false));

        return view('livewire.proposal-roadmap', [
            'phases' => $phases,
            'hasConditional' => $hasConditional,
        ]);
    }
}
