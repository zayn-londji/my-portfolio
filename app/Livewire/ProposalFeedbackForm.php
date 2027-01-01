<?php

namespace App\Livewire;

use App\Models\Proposal;
use App\Models\ProposalResponse;
use App\Services\Proposals\ProposalTrackingService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class ProposalFeedbackForm extends Component
{
    public Proposal $proposal;

    public bool $isPreview = false;

    public string $respondentName = '';

    public string $selectedBudgetOption = '';

    /** @var list<string> */
    public array $selectedBricks = [];

    /** @var array<string, array{status?: string, note?: string, text?: string}> */
    public array $answers = [];

    public string $freeComment = '';

    public bool $submitted = false;

    public ?string $whatsappUrl = null;

    public function mount(Proposal $proposal, bool $isPreview = false): void
    {
        $this->proposal = $proposal;
        $this->isPreview = $isPreview;
        $this->respondentName = (string) ($proposal->client_name ?? '');

        $recommended = collect($proposal->budget_options ?? [])
            ->first(fn ($opt) => is_array($opt) && filter_var($opt['is_recommended'] ?? false, FILTER_VALIDATE_BOOLEAN));

        if (is_array($recommended) && filled($recommended['name'] ?? null)) {
            $this->selectedBudgetOption = (string) $recommended['name'];
        }

        if ($proposal->allow_brick_selection) {
            $this->selectedBricks = $proposal->defaultSelectedBrickTitles();
        }

        foreach ($proposal->normalizedQuestions() as $question) {
            $this->answers[$question['id']] = $question['type'] === 'text'
                ? ['text' => '']
                : ['status' => '', 'note' => ''];
        }

        $this->refreshWhatsappUrl();
    }

    public function selectBudgetOption(string $optionName): void
    {
        $this->selectedBudgetOption = $this->selectedBudgetOption === $optionName ? '' : $optionName;
        $this->refreshWhatsappUrl();
    }

    /**
     * @param  list<string>  $bricks
     */
    #[On('proposal-bricks-updated')]
    public function onBricksUpdated(array $bricks = []): void
    {
        $this->selectedBricks = array_values(array_filter(array_map('strval', $bricks)));
        $this->refreshWhatsappUrl($this->submitted);
    }

    public function setAnswerStatus(string $questionId, string $status): void
    {
        if (! in_array($status, ['oui', 'non', 'a_verifier'], true)) {
            return;
        }

        $current = $this->answers[$questionId] ?? [];
        $current['status'] = ($current['status'] ?? '') === $status ? '' : $status;
        $this->answers[$questionId] = $current;
    }

    public function submit(ProposalTrackingService $tracker): void
    {
        $rules = [
            'respondentName' => ['nullable', 'string', 'max:160'],
            'freeComment' => ['nullable', 'string', 'max:2000'],
        ];
        $messages = [];

        $questions = $this->proposal->normalizedQuestions();
        foreach ($questions as $q) {
            if (! $q['required']) {
                continue;
            }
            $id = $q['id'];
            if ($q['type'] === 'text') {
                $rules["answers.{$id}.text"] = ['required', 'string', 'max:1000'];
                $messages["answers.{$id}.text.required"] = 'Merci de répondre à cette question.';
            } else {
                $rules["answers.{$id}.status"] = ['required', 'in:oui,non,a_verifier'];
                $messages["answers.{$id}.status.required"] = 'Merci de sélectionner Oui, Non ou À vérifier.';
            }
        }

        $this->validate($rules, $messages);

        $formattedAnswers = [];
        foreach ($questions as $q) {
            $id = $q['id'];
            $entry = $this->answers[$id] ?? [];
            $formattedAnswers[$id] = array_filter([
                'question' => $q['question'],
                'type' => $q['type'],
                'status' => $q['type'] === 'yes_no_unsure' ? ($entry['status'] ?? null) : null,
                'note' => $q['type'] === 'yes_no_unsure' ? trim((string) ($entry['note'] ?? '')) : null,
                'text' => $q['type'] === 'text' ? trim((string) ($entry['text'] ?? '')) : null,
            ], fn ($value) => $value !== null && $value !== '');
        }

        if (! $this->isPreview) {
            $request = request();
            $rateKey = 'proposal-feedback:'.$this->proposal->id.':'.sha1((string) $request->ip());
            if (RateLimiter::tooManyAttempts($rateKey, 8)) {
                $this->addError('freeComment', 'Trop de tentatives récentes. Merci de patienter quelques minutes.');

                return;
            }
            RateLimiter::hit($rateKey, 600);

            $createdResponse = ProposalResponse::create([
                'proposal_id' => $this->proposal->id,
                'respondent_name' => trim($this->respondentName) !== '' ? trim($this->respondentName) : $this->proposal->client_name,
                'selected_budget_option' => $this->selectedBudgetOption !== '' ? $this->selectedBudgetOption : null,
                'selected_bricks' => $this->selectedBricks !== [] ? $this->selectedBricks : null,
                'answers' => $formattedAnswers,
                'free_comment' => trim($this->freeComment) !== '' ? trim($this->freeComment) : null,
                'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);

            $tracker->recordEvent(
                $this->proposal,
                $request,
                'response_submitted',
                [
                    'selected_budget_option' => $this->selectedBudgetOption ?: null,
                    'selected_bricks' => $this->selectedBricks !== [] ? $this->selectedBricks : null,
                    'answered_count' => count(array_filter($formattedAnswers, fn (array $a) => isset($a['status']) || isset($a['text']))),
                ],
                false,
                $createdResponse
            );
        }

        $this->submitted = true;
        $this->refreshWhatsappUrl(cadrageCompleted: true);
    }

    public function refreshWhatsappUrl(bool $cadrageCompleted = false): void
    {
        $params = ['slug' => $this->proposal->slug];
        if ($this->selectedBudgetOption !== '') {
            $params['option'] = $this->selectedBudgetOption;
        }
        if ($this->selectedBricks !== []) {
            $params['bricks'] = implode(' | ', $this->selectedBricks);
        }
        if ($cadrageCompleted) {
            $params['note'] = 'cadrage_complete';
        }

        $this->whatsappUrl = route('proposals.whatsapp', $params);
        $this->dispatch('proposal-whatsapp-url-updated', url: $this->whatsappUrl);
    }

    public function answeredQuestionsCount(): int
    {
        $count = 0;
        foreach ($this->proposal->normalizedQuestions() as $q) {
            $entry = $this->answers[$q['id']] ?? [];
            $hasStatus = filled($entry['status'] ?? null);
            $hasText = filled(trim((string) ($entry['text'] ?? '')));
            if ($hasStatus || $hasText) {
                $count++;
            }
        }

        return $count;
    }

    public function render()
    {
        return view('livewire.proposal-feedback-form', [
            'questions' => $this->proposal->normalizedQuestions(),
            'answeredCount' => $this->answeredQuestionsCount(),
            'budgetOptions' => array_values(array_filter((array) ($this->proposal->budget_options ?? []), 'is_array')),
            'bookingUrl' => $this->proposal->resolvedBookingUrl(),
        ]);
    }
}
