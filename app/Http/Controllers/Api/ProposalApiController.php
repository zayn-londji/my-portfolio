<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithContentApi;
use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalBrick;
use App\Models\ProposalProof;
use App\Models\ProposalTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProposalApiController extends Controller
{
    use InteractsWithContentApi;

    /** @var list<string> */
    private const PUBLISH_STATUSES = ['ready', 'sent', 'accepted'];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:all,draft,ready,sent,viewed,responded,accepted,archived'],
            'is_active' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:160'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Proposal::query()->withCount(['responses', 'caseStudies']);

        $status = $validated['status'] ?? 'all';
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if (array_key_exists('is_active', $validated) && $validated['is_active'] !== null) {
            $query->where('is_active', (bool) $validated['is_active']);
        }

        if (filled($validated['search'] ?? null)) {
            $term = '%'.trim((string) $validated['search']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('client_name', 'like', $term)
                    ->orWhere('company_name', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('sector', 'like', $term);
            });
        }

        $items = $query->latest('id')->paginate($validated['per_page'] ?? 20);

        return response()->json($items);
    }

    public function show(Proposal $proposal): JsonResponse
    {
        $proposal->load([
            'template:id,slug,name,sector_label',
            'caseStudies',
            'responses' => fn ($query) => $query->latest()->limit(10),
        ]);

        return response()->json($this->serializeProposalResponse($proposal));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: false));

        $status = (string) ($data['status'] ?? 'draft');
        $isActive = (bool) ($data['is_active'] ?? false);

        if ($isActive || in_array($status, self::PUBLISH_STATUSES, true)) {
            $this->ensureCanPublish($request, 'api-content-publish');
        }

        $template = $this->resolveTemplate($data['template_id'] ?? null, $data['template_slug'] ?? null);
        $templatePayload = $template ? $template->buildFormPayload() : [];
        $templateCaseStudyIds = array_values(array_map('intval', (array) ($templatePayload['caseStudies'] ?? [])));
        unset($templatePayload['caseStudies']);

        $title = filled($data['title'] ?? null)
            ? (string) $data['title']
            : (string) ($templatePayload['title'] ?? 'Proposition stratégique — '.($data['company_name'] ?? $data['client_name']));

        $slug = filled($data['slug'] ?? null)
            ? (string) $data['slug']
            : Proposal::generateUniqueSlug($data['company_name'] ?? $data['client_name'] ?? $title);

        $attributes = [
            'slug' => $slug,
            'template_id' => $template?->id,
            'user_id' => $request->user()?->id,
            'status' => $status,
            'client_name' => $data['client_name'],
            'company_name' => $data['company_name'] ?? null,
            'sector' => $data['sector'] ?? ($templatePayload['sector'] ?? null),
            'client_whatsapp' => $data['client_whatsapp'] ?? null,
            'client_email' => $data['client_email'] ?? null,
            'title' => $title,
            'hero_subtitle' => array_key_exists('hero_subtitle', $data) ? $data['hero_subtitle'] : ($templatePayload['hero_subtitle'] ?? null),
            'intro_message' => array_key_exists('intro_message', $data) ? $data['intro_message'] : ($templatePayload['intro_message'] ?? null),
            'intro_media_url' => $data['intro_media_url'] ?? null,
            'intro_media_path' => $data['intro_media_path'] ?? null,
            'intro_media_label' => $data['intro_media_label'] ?? null,
            'key_highlights' => Proposal::normalizeStringList($data['key_highlights'] ?? []),
            'understood_context' => array_key_exists('understood_context', $data) ? $data['understood_context'] : ($templatePayload['understood_context'] ?? null),
            'understood_goals' => array_key_exists('understood_goals', $data)
                ? Proposal::normalizeStringList($data['understood_goals'])
                : Proposal::normalizeStringList($templatePayload['understood_goals'] ?? []),
            'show_reframing' => array_key_exists('show_reframing', $data) ? (bool) $data['show_reframing'] : (bool) ($templatePayload['show_reframing'] ?? true),
            'reframing_title' => array_key_exists('reframing_title', $data) ? $data['reframing_title'] : ($templatePayload['reframing_title'] ?? null),
            'reframing_before_title' => array_key_exists('reframing_before_title', $data) ? $data['reframing_before_title'] : ($templatePayload['reframing_before_title'] ?? null),
            'reframing_before_points' => array_key_exists('reframing_before_points', $data)
                ? Proposal::normalizeStringList($data['reframing_before_points'])
                : Proposal::normalizeStringList($templatePayload['reframing_before_points'] ?? []),
            'reframing_after_title' => array_key_exists('reframing_after_title', $data) ? $data['reframing_after_title'] : ($templatePayload['reframing_after_title'] ?? null),
            'reframing_after_points' => array_key_exists('reframing_after_points', $data)
                ? Proposal::normalizeStringList($data['reframing_after_points'])
                : Proposal::normalizeStringList($templatePayload['reframing_after_points'] ?? []),
            'reframing_takeaway' => array_key_exists('reframing_takeaway', $data) ? $data['reframing_takeaway'] : ($templatePayload['reframing_takeaway'] ?? null),
            'reframing_image' => $data['reframing_image'] ?? null,
            'bricks' => array_key_exists('bricks', $data)
                ? $this->normalizeBricks((array) ($data['bricks'] ?? []))
                : (array) ($templatePayload['bricks'] ?? []),
            'allow_brick_selection' => (bool) ($data['allow_brick_selection'] ?? false),
            'show_roadmap' => array_key_exists('show_roadmap', $data) ? (bool) $data['show_roadmap'] : (bool) ($templatePayload['show_roadmap'] ?? true),
            'roadmap_title' => array_key_exists('roadmap_title', $data) ? $data['roadmap_title'] : ($templatePayload['roadmap_title'] ?? 'Feuille de route proposée'),
            'roadmap_phases' => array_key_exists('roadmap_phases', $data)
                ? array_values((array) ($data['roadmap_phases'] ?? []))
                : array_values((array) ($templatePayload['roadmap_phases'] ?? [])),
            'custom_proofs' => array_key_exists('custom_proofs', $data)
                ? array_values((array) ($data['custom_proofs'] ?? []))
                : [],
            'show_questions' => array_key_exists('show_questions', $data) ? (bool) $data['show_questions'] : (bool) ($templatePayload['show_questions'] ?? true),
            'questions_title' => array_key_exists('questions_title', $data) ? $data['questions_title'] : 'Quelques vérifications avant de démarrer',
            'questions_intro' => $data['questions_intro'] ?? null,
            'questions' => array_key_exists('questions', $data)
                ? $this->normalizeQuestions((array) ($data['questions'] ?? []))
                : $this->normalizeQuestions((array) ($templatePayload['questions'] ?? [])),
            'show_budget' => array_key_exists('show_budget', $data) ? (bool) $data['show_budget'] : (bool) ($templatePayload['show_budget'] ?? false),
            'budget_title' => array_key_exists('budget_title', $data) ? $data['budget_title'] : 'Options & orientation budgétaire',
            'budget_disclaimer' => $data['budget_disclaimer'] ?? 'Fourchettes indicatives avant devis officiel. Le tarif définitif est confirmé après nos questions de cadrage.',
            'currency' => $data['currency'] ?? 'XAF',
            'budget_options' => array_key_exists('budget_options', $data)
                ? $this->normalizeBudgetOptions((array) ($data['budget_options'] ?? []))
                : $this->normalizeBudgetOptions((array) ($templatePayload['budget_options'] ?? [])),
            'whatsapp_number_override' => $data['whatsapp_number_override'] ?? null,
            'whatsapp_cta_label' => $data['whatsapp_cta_label'] ?? null,
            'whatsapp_prefill_message' => $data['whatsapp_prefill_message'] ?? null,
            'booking_url_override' => $data['booking_url_override'] ?? null,
            'is_active' => $isActive,
            'allow_pdf_download' => array_key_exists('allow_pdf_download', $data) ? (bool) $data['allow_pdf_download'] : true,
            'notify_on_open' => array_key_exists('notify_on_open', $data) ? (bool) $data['notify_on_open'] : true,
            'notify_on_response' => array_key_exists('notify_on_response', $data) ? (bool) $data['notify_on_response'] : true,
            'access_code_hash' => filled($data['access_code'] ?? null) ? Hash::make((string) $data['access_code']) : null,
            'expires_at' => filled($data['expires_at'] ?? null) ? Carbon::parse((string) $data['expires_at']) : null,
            'sent_at' => $status === 'sent' ? now() : null,
        ];

        // Append bricks (+ their unique default questions)
        if (! empty($data['brick_ids'])) {
            [$attributes['bricks'], $attributes['questions'], $addedQuestions] = $this->appendBricksByIds(
                $attributes['bricks'],
                $attributes['questions'],
                array_map('intval', (array) $data['brick_ids']),
            );
            if ($addedQuestions > 0 && ! array_key_exists('show_questions', $data)) {
                $attributes['show_questions'] = true;
            }
        }

        // Append proofs
        if (! empty($data['proof_ids'])) {
            $attributes['custom_proofs'] = $this->appendProofsByIds(
                $attributes['custom_proofs'],
                array_map('intval', (array) $data['proof_ids']),
            );
        }

        $caseStudyIds = array_key_exists('case_study_ids', $data)
            ? array_values(array_map('intval', (array) ($data['case_study_ids'] ?? [])))
            : $templateCaseStudyIds;

        $proposal = DB::transaction(function () use ($attributes, $caseStudyIds): Proposal {
            $created = Proposal::create($attributes);
            if ($caseStudyIds !== []) {
                $this->syncCaseStudies($created, $caseStudyIds);
            }

            return $created;
        });

        $this->auditMutation($request, 'create', 'proposal', $proposal->slug, [
            'status' => $proposal->status,
            'is_active' => $proposal->is_active,
            'has_access_code' => $proposal->requiresAccessCode(),
            'template_id' => $proposal->template_id,
        ]);

        return response()->json(
            $this->serializeProposalResponse($proposal->fresh(), 'Proposition créée avec succès.'),
            201,
        );
    }

    public function update(Request $request, Proposal $proposal): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: true, ignoreId: $proposal->id));

        $activatingNow = $request->has('is_active') && $request->boolean('is_active') && ! $proposal->is_active;
        $publishingStatusNow = isset($data['status'])
            && in_array($data['status'], self::PUBLISH_STATUSES, true)
            && $data['status'] !== $proposal->status;

        if ($activatingNow || $publishingStatusNow) {
            $this->ensureCanPublish($request, 'api-content-publish');
        }

        $appendBrickIds = array_map('intval', (array) ($data['append_brick_ids'] ?? []));
        $appendProofIds = array_map('intval', (array) ($data['append_proof_ids'] ?? []));
        $hasCaseStudyIds = array_key_exists('case_study_ids', $data);
        $caseStudyIds = $hasCaseStudyIds ? array_values(array_map('intval', (array) ($data['case_study_ids'] ?? []))) : [];
        $accessCode = $data['access_code'] ?? null;
        $clearAccessCode = (bool) ($data['clear_access_code'] ?? false);

        unset(
            $data['template_slug'],
            $data['brick_ids'],
            $data['proof_ids'],
            $data['append_brick_ids'],
            $data['append_proof_ids'],
            $data['case_study_ids'],
            $data['access_code'],
            $data['clear_access_code'],
        );

        foreach (['key_highlights', 'understood_goals', 'reframing_before_points', 'reframing_after_points'] as $listField) {
            if (array_key_exists($listField, $data)) {
                $data[$listField] = Proposal::normalizeStringList($data[$listField]);
            }
        }

        if (array_key_exists('bricks', $data)) {
            $data['bricks'] = $this->normalizeBricks((array) ($data['bricks'] ?? []));
        }

        if (array_key_exists('questions', $data)) {
            $data['questions'] = $this->normalizeQuestions((array) ($data['questions'] ?? []));
        }

        if (array_key_exists('budget_options', $data)) {
            $data['budget_options'] = $this->normalizeBudgetOptions((array) ($data['budget_options'] ?? []));
        }

        if ($appendBrickIds !== []) {
            $currentBricks = array_key_exists('bricks', $data) ? $data['bricks'] : (array) ($proposal->bricks ?? []);
            $currentQuestions = array_key_exists('questions', $data) ? $data['questions'] : (array) ($proposal->questions ?? []);
            [$data['bricks'], $data['questions'], $addedQuestions] = $this->appendBricksByIds(
                $currentBricks,
                $currentQuestions,
                $appendBrickIds,
            );
            if ($addedQuestions > 0 && ! array_key_exists('show_questions', $data)) {
                $data['show_questions'] = true;
            }
        }

        if ($appendProofIds !== []) {
            $currentProofs = array_key_exists('custom_proofs', $data) ? (array) $data['custom_proofs'] : (array) ($proposal->custom_proofs ?? []);
            $data['custom_proofs'] = $this->appendProofsByIds($currentProofs, $appendProofIds);
        }

        if ($clearAccessCode) {
            $data['access_code_hash'] = null;
        } elseif (filled($accessCode)) {
            $data['access_code_hash'] = Hash::make((string) $accessCode);
        }

        if (array_key_exists('expires_at', $data)) {
            $data['expires_at'] = filled($data['expires_at']) ? Carbon::parse((string) $data['expires_at']) : null;
        }

        if (($data['status'] ?? null) === 'sent' && $proposal->sent_at === null) {
            $data['sent_at'] = now();
        }

        DB::transaction(function () use ($proposal, $data, $hasCaseStudyIds, $caseStudyIds): void {
            if ($data !== []) {
                $proposal->update($data);
            }
            if ($hasCaseStudyIds) {
                $this->syncCaseStudies($proposal, $caseStudyIds);
            }
        });

        $fresh = $proposal->fresh();

        $this->auditMutation($request, 'update', 'proposal', $fresh->slug, [
            'status' => $fresh->status,
            'is_active' => $fresh->is_active,
            'has_access_code' => $fresh->requiresAccessCode(),
        ]);

        return response()->json($this->serializeProposalResponse($fresh, 'Proposition mise à jour.'));
    }

    public function duplicate(Request $request, Proposal $proposal): JsonResponse
    {
        $data = $request->validate([
            'client_name' => ['nullable', 'string', 'max:160'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'sector' => ['nullable', 'string', 'max:120'],
            'client_whatsapp' => ['nullable', 'string', 'max:40'],
            'client_email' => ['nullable', 'email', 'max:160'],
            'title' => ['nullable', 'string', 'max:255'],
            'hero_subtitle' => ['nullable', 'string', 'max:300'],
            'intro_message' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $wantsActive = (bool) ($data['is_active'] ?? false);
        if ($wantsActive) {
            $this->ensureCanPublish($request, 'api-content-publish');
        }

        $copy = $proposal->cloneForNewClient();

        $overrides = [
            'is_active' => $wantsActive,
            'user_id' => $request->user()?->id ?? $copy->user_id,
        ];
        foreach (['client_name', 'company_name', 'sector', 'client_whatsapp', 'client_email', 'title', 'hero_subtitle', 'intro_message'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $overrides[$field] = $data[$field];
            }
        }
        $copy->update($overrides);

        $fresh = $copy->fresh();

        $this->auditMutation($request, 'duplicate', 'proposal', $fresh->slug, [
            'source_proposal' => $proposal->slug,
            'is_active' => $fresh->is_active,
        ]);

        return response()->json(
            $this->serializeProposalResponse($fresh, 'Proposition dupliquée avec succès.'),
            201,
        );
    }

    public function destroy(Request $request, Proposal $proposal): JsonResponse
    {
        $slug = $proposal->slug;
        $proposal->delete();

        $this->auditMutation($request, 'delete', 'proposal', $slug);

        return response()->json(['message' => 'Proposition supprimée.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeProposalResponse(Proposal $proposal, ?string $message = null): array
    {
        $proposal->loadMissing(['template:id,slug,name,sector_label', 'caseStudies']);

        $payload = [
            'public_url' => $proposal->publicUrl(),
            'preview_url' => $proposal->previewUrl(),
            'pdf_url' => $proposal->pdfUrl(),
            'admin_pdf_url' => $proposal->adminPdfUrl(),
            'admin_url' => $this->adminUrl('proposals', $proposal->id),
            'whatsapp_send_url' => $proposal->buildSendToClientWhatsappUrl(),
            'follow_up' => $proposal->followUpStatus(),
            'has_access_code' => $proposal->requiresAccessCode(),
            'data' => $proposal,
        ];

        if ($message !== null) {
            return ['message' => $message] + $payload;
        }

        return $payload;
    }

    private function resolveTemplate(mixed $templateId, mixed $templateSlug): ?ProposalTemplate
    {
        if (is_numeric($templateId) && (int) $templateId > 0) {
            return ProposalTemplate::find((int) $templateId);
        }

        if (is_string($templateSlug) && trim($templateSlug) !== '') {
            return ProposalTemplate::where('slug', trim($templateSlug))->first();
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $existingBricks
     * @param  array<int, array<string, mixed>>  $existingQuestions
     * @param  list<int>  $brickIds
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>, 2: int}
     */
    private function appendBricksByIds(array $existingBricks, array $existingQuestions, array $brickIds): array
    {
        $bricks = array_values(array_filter($existingBricks, 'is_array'));
        $questions = array_values(array_filter($existingQuestions, 'is_array'));

        $existingBrickIds = [];
        foreach ($bricks as $b) {
            if (isset($b['source_brick_id']) && is_numeric($b['source_brick_id'])) {
                $existingBrickIds[(int) $b['source_brick_id']] = true;
            }
        }

        $questionFingerprints = [];
        foreach ($questions as $q) {
            $text = trim((string) ($q['question'] ?? ''));
            if ($text !== '') {
                $fp = mb_strtolower(preg_replace('/\s+/u', ' ', $text) ?? $text);
                $questionFingerprints[$fp] = true;
            }
        }

        $models = ProposalBrick::query()->whereIn('id', $brickIds)->get()->keyBy('id');
        $addedQuestions = 0;

        foreach ($brickIds as $id) {
            /** @var ProposalBrick|null $brick */
            $brick = $models->get($id);
            if (! $brick || isset($existingBrickIds[$brick->id])) {
                continue;
            }

            $bricks[] = $brick->toProposalBrickArray();
            $existingBrickIds[$brick->id] = true;

            foreach ($brick->normalizedDefaultQuestions() as $q) {
                $fp = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $q['question'])) ?? '');
                if (! isset($questionFingerprints[$fp])) {
                    $questions[] = $q;
                    $questionFingerprints[$fp] = true;
                    $addedQuestions++;
                }
            }
        }

        return [$bricks, $questions, $addedQuestions];
    }

    /**
     * @param  array<int, array<string, mixed>>  $existingProofs
     * @param  list<int>  $proofIds
     * @return list<array<string, mixed>>
     */
    private function appendProofsByIds(array $existingProofs, array $proofIds): array
    {
        $proofs = array_values(array_filter($existingProofs, 'is_array'));
        $existingIds = [];
        foreach ($proofs as $p) {
            if (isset($p['source_proof_id']) && is_numeric($p['source_proof_id'])) {
                $existingIds[(int) $p['source_proof_id']] = true;
            }
        }

        $models = ProposalProof::query()->whereIn('id', $proofIds)->get()->keyBy('id');
        foreach ($proofIds as $id) {
            /** @var ProposalProof|null $proof */
            $proof = $models->get($id);
            if (! $proof || isset($existingIds[$proof->id])) {
                continue;
            }
            $proofs[] = $proof->toProposalProofArray();
            $existingIds[$proof->id] = true;
        }

        return $proofs;
    }

    /**
     * @param  array<int, mixed>  $bricks
     * @return list<array<string, mixed>>
     */
    private function normalizeBricks(array $bricks): array
    {
        $out = [];
        foreach ($bricks as $brick) {
            if (! is_array($brick)) {
                continue;
            }
            $brick['deliverables'] = Proposal::normalizeStringList($brick['deliverables'] ?? []);
            $brick['is_optional'] = (bool) ($brick['is_optional'] ?? false);
            $brick['selected_by_default'] = array_key_exists('selected_by_default', $brick)
                ? (bool) $brick['selected_by_default']
                : true;
            $out[] = $brick;
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $questions
     * @return list<array<string, mixed>>
     */
    private function normalizeQuestions(array $questions): array
    {
        $out = [];
        foreach ($questions as $row) {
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

    /**
     * @param  array<int, mixed>  $options
     * @return list<array<string, mixed>>
     */
    private function normalizeBudgetOptions(array $options): array
    {
        $out = [];
        foreach ($options as $opt) {
            if (! is_array($opt)) {
                continue;
            }
            if (array_key_exists('features', $opt)) {
                $opt['features'] = Proposal::normalizeStringList($opt['features']);
            }
            $opt['is_recommended'] = (bool) ($opt['is_recommended'] ?? false);
            $out[] = $opt;
        }

        return $out;
    }

    /**
     * @param  list<int>  $caseStudyIds
     */
    private function syncCaseStudies(Proposal $proposal, array $caseStudyIds): void
    {
        $sync = [];
        foreach (array_values(array_unique($caseStudyIds)) as $index => $caseStudyId) {
            $sync[$caseStudyId] = ['sort_order' => $index];
        }
        $proposal->caseStudies()->sync($sync);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $isUpdate, ?int $ignoreId = null): array
    {
        $slugRules = ['nullable', 'string', 'max:140', Rule::unique('proposals', 'slug')];
        if ($isUpdate) {
            $slugRules = [
                'sometimes',
                'string',
                'max:140',
                Rule::unique('proposals', 'slug')->ignore($ignoreId),
            ];
        }

        $rules = [
            'template_id' => ['nullable', 'integer', 'exists:proposal_templates,id'],
            'template_slug' => ['nullable', 'string', 'max:120', 'exists:proposal_templates,slug'],
            'client_name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:160'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'sector' => ['nullable', 'string', 'max:120'],
            'client_whatsapp' => ['nullable', 'string', 'max:40'],
            'client_email' => ['nullable', 'email', 'max:160'],
            'title' => $isUpdate
                ? ['sometimes', 'string', 'max:255']
                : ['required_without_all:template_id,template_slug', 'nullable', 'string', 'max:255'],
            'slug' => $slugRules,
            'hero_subtitle' => ['nullable', 'string', 'max:300'],
            'intro_message' => ['nullable', 'string'],
            'intro_media_url' => ['nullable', 'url', 'max:500'],
            'intro_media_path' => ['nullable', 'string', 'max:500'],
            'intro_media_label' => ['nullable', 'string', 'max:160'],
            'key_highlights' => ['nullable', 'array'],
            'understood_context' => ['nullable', 'string'],
            'understood_goals' => ['nullable', 'array'],
            'show_reframing' => ['nullable', 'boolean'],
            'reframing_title' => ['nullable', 'string', 'max:255'],
            'reframing_before_title' => ['nullable', 'string', 'max:180'],
            'reframing_before_points' => ['nullable', 'array'],
            'reframing_after_title' => ['nullable', 'string', 'max:180'],
            'reframing_after_points' => ['nullable', 'array'],
            'reframing_takeaway' => ['nullable', 'string'],
            'reframing_image' => ['nullable', 'string', 'max:255'],
            'bricks' => ['nullable', 'array'],
            'bricks.*.source_brick_id' => ['nullable', 'integer'],
            'bricks.*.title' => ['required', 'string', 'max:180'],
            'bricks.*.badge_label' => ['nullable', 'string', 'max:60'],
            'bricks.*.typical_duration' => ['nullable', 'string', 'max:80'],
            'bricks.*.why_it_matters' => ['required', 'string'],
            'bricks.*.deliverables' => ['nullable', 'array'],
            'bricks.*.client_impact' => ['nullable', 'string'],
            'bricks.*.is_optional' => ['nullable', 'boolean'],
            'bricks.*.selected_by_default' => ['nullable', 'boolean'],
            'bricks.*.price_xaf' => ['nullable', 'numeric', 'min:0'],
            'bricks.*.price_eur' => ['nullable', 'numeric', 'min:0'],
            'allow_brick_selection' => ['nullable', 'boolean'],
            'show_roadmap' => ['nullable', 'boolean'],
            'roadmap_title' => ['nullable', 'string', 'max:255'],
            'roadmap_phases' => ['nullable', 'array'],
            'roadmap_phases.*.phase' => ['required', 'string', 'max:120'],
            'roadmap_phases.*.title' => ['required', 'string', 'max:180'],
            'roadmap_phases.*.duration' => ['nullable', 'string', 'max:80'],
            'roadmap_phases.*.description' => ['nullable', 'string'],
            'roadmap_phases.*.linked_brick' => ['nullable', 'string', 'max:180'],
            'case_study_ids' => ['nullable', 'array'],
            'case_study_ids.*' => ['integer', 'exists:case_studies,id'],
            'custom_proofs' => ['nullable', 'array'],
            'custom_proofs.*.source_proof_id' => ['nullable', 'integer'],
            'custom_proofs.*.title' => ['required', 'string', 'max:180'],
            'custom_proofs.*.category' => ['nullable', 'string', 'max:40'],
            'custom_proofs.*.result_label' => ['nullable', 'string', 'max:120'],
            'custom_proofs.*.context' => ['nullable', 'string'],
            'custom_proofs.*.image' => ['nullable', 'string', 'max:500'],
            'custom_proofs.*.video_url' => ['nullable', 'url', 'max:500'],
            'custom_proofs.*.video_path' => ['nullable', 'string', 'max:500'],
            'custom_proofs.*.media_aspect' => ['nullable', 'string', 'max:20'],
            'custom_proofs.*.external_url' => ['nullable', 'url', 'max:500'],
            'custom_proofs.*.caption' => ['nullable', 'string', 'max:255'],
            'show_questions' => ['nullable', 'boolean'],
            'questions_title' => ['nullable', 'string', 'max:255'],
            'questions_intro' => ['nullable', 'string'],
            'questions' => ['nullable', 'array'],
            'questions.*.id' => ['nullable', 'string', 'max:80'],
            'questions.*.question' => ['required', 'string', 'max:500'],
            'questions.*.type' => ['nullable', 'in:yes_no_unsure,text'],
            'questions.*.helper_text' => ['nullable', 'string', 'max:255'],
            'questions.*.required' => ['nullable', 'boolean'],
            'show_budget' => ['nullable', 'boolean'],
            'budget_title' => ['nullable', 'string', 'max:255'],
            'budget_disclaimer' => ['nullable', 'string'],
            'currency' => ['nullable', 'in:XAF,EUR,BOTH'],
            'budget_options' => ['nullable', 'array'],
            'budget_options.*.name' => ['required', 'string', 'max:160'],
            'budget_options.*.tagline' => ['nullable', 'string', 'max:255'],
            'budget_options.*.price_xaf' => ['nullable', 'numeric', 'min:0'],
            'budget_options.*.price_eur' => ['nullable', 'numeric', 'min:0'],
            'budget_options.*.is_recommended' => ['nullable', 'boolean'],
            'budget_options.*.features' => ['nullable', 'array'],
            'whatsapp_number_override' => ['nullable', 'string', 'max:40'],
            'whatsapp_cta_label' => ['nullable', 'string', 'max:120'],
            'whatsapp_prefill_message' => ['nullable', 'string'],
            'booking_url_override' => ['nullable', 'url', 'max:255'],
            'status' => ['nullable', Rule::in(array_keys(Proposal::STATUSES))],
            'is_active' => ['nullable', 'boolean'],
            'allow_pdf_download' => ['nullable', 'boolean'],
            'notify_on_open' => ['nullable', 'boolean'],
            'notify_on_response' => ['nullable', 'boolean'],
            'access_code' => ['nullable', 'string', 'max:60'],
            'expires_at' => ['nullable', 'date'],
        ];

        if ($isUpdate) {
            $rules['append_brick_ids'] = ['nullable', 'array'];
            $rules['append_brick_ids.*'] = ['integer', 'exists:proposal_bricks,id'];
            $rules['append_proof_ids'] = ['nullable', 'array'];
            $rules['append_proof_ids.*'] = ['integer', 'exists:proposal_proofs,id'];
            $rules['clear_access_code'] = ['nullable', 'boolean'];
        } else {
            $rules['brick_ids'] = ['nullable', 'array'];
            $rules['brick_ids.*'] = ['integer', 'exists:proposal_bricks,id'];
            $rules['proof_ids'] = ['nullable', 'array'];
            $rules['proof_ids.*'] = ['integer', 'exists:proposal_proofs,id'];
        }

        return $rules;
    }
}
