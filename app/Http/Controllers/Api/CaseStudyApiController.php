<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithContentApi;
use App\Http\Controllers\Controller;
use App\Models\CaseStudy;
use App\Services\ContentSeoAnalyzer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CaseStudyApiController extends Controller
{
    use InteractsWithContentApi;

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:all,published,draft'],
            'category' => ['nullable', 'string', 'max:120'],
            'search' => ['nullable', 'string', 'max:160'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $status = $validated['status'] ?? 'all';

        $query = match ($status) {
            'published' => CaseStudy::published(),
            'draft' => CaseStudy::query()->where(function ($sub): void {
                $sub->whereNull('published_at')->orWhere('published_at', '>', now());
            }),
            default => CaseStudy::query(),
        };

        if (filled($validated['category'] ?? null)) {
            $query->where('category', (string) $validated['category']);
        }

        if (filled($validated['search'] ?? null)) {
            $term = '%'.trim((string) $validated['search']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('title', 'like', $term)
                    ->orWhere('client_name', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('industry', 'like', $term);
            });
        }

        $items = $query
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json($items);
    }

    public function store(Request $request, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: false));

        $wantsPublish = $request->boolean('publish') || filled($data['published_at'] ?? null);
        $publishedAt = null;
        if ($wantsPublish) {
            $this->ensureCanPublish($request, 'api-content-publish');
            $publishedAt = filled($data['published_at'] ?? null)
                ? Carbon::parse((string) $data['published_at'])
                : now();
        }

        $slug = Str::slug($data['slug'] ?? $data['title']) ?: 'etude-de-cas';
        if (CaseStudy::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $caseStudy = CaseStudy::create([
            'slug' => $slug,
            'title' => $data['title'],
            'client_name' => $data['client_name'],
            'industry' => $data['industry'],
            'timeline' => $data['timeline'] ?? null,
            'role' => $data['role'] ?? null,
            'location' => $data['location'] ?? null,
            'category' => $data['category'],
            'summary' => $data['summary'],
            'challenge' => $data['challenge'] ?? null,
            'solution' => $data['solution'] ?? null,
            'results' => $data['results'] ?? null,
            'key_steps' => $data['key_steps'] ?? [],
            'deliverables' => array_values(array_filter(array_map('strval', (array) ($data['deliverables'] ?? [])))),
            'tools' => array_values(array_filter(array_map('strval', (array) ($data['tools'] ?? [])))),
            'metrics' => $data['metrics'] ?? [],
            'cover_image' => $data['cover_image'] ?? null,
            'gallery' => $data['gallery'] ?? [],
            'video_url' => $data['video_url'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'quote_text' => $data['quote_text'] ?? null,
            'quote_author' => $data['quote_author'] ?? null,
            'quote_role' => $data['quote_role'] ?? null,
            'quote_avatar' => $data['quote_avatar'] ?? null,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'is_hero_featured' => (bool) ($data['is_hero_featured'] ?? false),
            'show_on_home' => (bool) ($data['show_on_home'] ?? false),
            'hero_badge' => $data['hero_badge'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'published_at' => $publishedAt,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'focus_keyword' => $data['focus_keyword'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
            'og_image' => $data['og_image'] ?? null,
            'robots_noindex' => (bool) ($data['robots_noindex'] ?? false),
        ]);

        $this->auditMutation($request, 'create', 'case_study', $caseStudy->slug, [
            'published' => $caseStudy->published_at !== null,
        ]);

        return response()->json([
            'message' => 'Étude de cas créée avec succès.',
            'url' => route('case-studies.show', $caseStudy),
            'admin_url' => $this->adminUrl('case-studies', $caseStudy->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzeCaseStudy($caseStudy)),
            'data' => $caseStudy,
        ], 201);
    }

    public function show(CaseStudy $caseStudy, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        return response()->json([
            'url' => route('case-studies.show', $caseStudy),
            'admin_url' => $this->adminUrl('case-studies', $caseStudy->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzeCaseStudy($caseStudy)),
            'data' => $caseStudy,
        ]);
    }

    public function update(Request $request, CaseStudy $caseStudy, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: true, ignoreId: $caseStudy->id));

        if (array_key_exists('slug', $data) && filled($data['slug'])) {
            $data['slug'] = Str::slug((string) $data['slug']) ?: $caseStudy->slug;
        }

        if (array_key_exists('deliverables', $data) && is_array($data['deliverables'])) {
            $data['deliverables'] = array_values(array_filter(array_map('strval', $data['deliverables'])));
        }

        if (array_key_exists('tools', $data) && is_array($data['tools'])) {
            $data['tools'] = array_values(array_filter(array_map('strval', $data['tools'])));
        }

        $hasPublishFlag = array_key_exists('publish', $data);
        $publishFlag = $hasPublishFlag ? (bool) $data['publish'] : null;
        unset($data['publish']);

        if ($hasPublishFlag) {
            if ($publishFlag === true) {
                $this->ensureCanPublish($request, 'api-content-publish');
                $data['published_at'] = filled($data['published_at'] ?? null)
                    ? Carbon::parse((string) $data['published_at'])
                    : ($caseStudy->published_at ?? now());
            } else {
                $data['published_at'] = null;
            }
        } elseif (array_key_exists('published_at', $data) && filled($data['published_at'])) {
            $this->ensureCanPublish($request, 'api-content-publish');
            $data['published_at'] = Carbon::parse((string) $data['published_at']);
        }

        $caseStudy->update($data);
        $fresh = $caseStudy->fresh();

        $this->auditMutation($request, 'update', 'case_study', $fresh->slug, [
            'published' => $fresh->published_at !== null,
        ]);

        return response()->json([
            'message' => 'Étude de cas mise à jour.',
            'url' => route('case-studies.show', $fresh),
            'admin_url' => $this->adminUrl('case-studies', $fresh->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzeCaseStudy($fresh)),
            'data' => $fresh,
        ]);
    }

    public function destroy(Request $request, CaseStudy $caseStudy): JsonResponse
    {
        $slug = $caseStudy->slug;
        $caseStudy->delete();

        $this->auditMutation($request, 'delete', 'case_study', $slug);

        return response()->json(['message' => 'Étude de cas supprimée.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $isUpdate, ?int $ignoreId = null): array
    {
        $slugRules = ['nullable', 'string', 'max:255'];
        if ($isUpdate) {
            $slugRules = [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('case_studies', 'slug')->ignore($ignoreId),
            ];
        }

        return [
            'title' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'slug' => $slugRules,
            'client_name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'industry' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'timeline' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:120'],
            'category' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:120'],
            'summary' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:2000'],
            'challenge' => ['nullable', 'string'],
            'solution' => ['nullable', 'string'],
            'results' => ['nullable', 'string'],
            'key_steps' => ['nullable', 'array'],
            'key_steps.*.title' => ['required', 'string', 'max:255'],
            'key_steps.*.detail' => ['required', 'string', 'max:2000'],
            'deliverables' => ['nullable', 'array'],
            'deliverables.*' => ['string', 'max:120'],
            'tools' => ['nullable', 'array'],
            'tools.*' => ['string', 'max:120'],
            'metrics' => ['nullable', 'array'],
            'metrics.*.value' => ['required', 'string', 'max:60'],
            'metrics.*.suffix' => ['nullable', 'string', 'max:30'],
            'metrics.*.label' => ['required', 'string', 'max:180'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'gallery' => ['nullable', 'array'],
            'gallery.*.image' => ['required', 'string', 'max:500'],
            'gallery.*.caption' => ['nullable', 'string', 'max:255'],
            'gallery.*.alt' => ['nullable', 'string', 'max:255'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'quote_text' => ['nullable', 'string', 'max:1500'],
            'quote_author' => ['nullable', 'string', 'max:180'],
            'quote_role' => ['nullable', 'string', 'max:180'],
            'quote_avatar' => ['nullable', 'string', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
            'is_hero_featured' => ['nullable', 'boolean'],
            'show_on_home' => ['nullable', 'boolean'],
            'hero_badge' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:160'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'robots_noindex' => ['nullable', 'boolean'],
            'publish' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
