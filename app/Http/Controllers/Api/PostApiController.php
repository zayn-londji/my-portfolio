<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithContentApi;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\ContentSeoAnalyzer;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostApiController extends Controller
{
    use InteractsWithContentApi;

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', 'in:published,draft,all'],
            'category' => ['nullable', 'string', 'max:100'],
            'is_premium' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:160'],
        ]);

        $status = $validated['status'] ?? 'published';

        $query = match ($status) {
            'draft' => Post::query()->where('status', 'draft'),
            'all' => Post::query(),
            default => Post::published(),
        };

        if (filled($validated['category'] ?? null)) {
            $query->where('category', (string) $validated['category']);
        }

        if (array_key_exists('is_premium', $validated) && $validated['is_premium'] !== null) {
            $query->where('is_premium', (bool) $validated['is_premium']);
        }

        if (filled($validated['search'] ?? null)) {
            $term = '%'.trim((string) $validated['search']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('title', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('excerpt', 'like', $term);
            });
        }

        $posts = $query
            ->latest('published_at')
            ->latest('id')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json($posts);
    }

    public function store(Request $request, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: false));

        $status = $data['status'] ?? 'draft';
        if ($status === 'published') {
            $this->ensureCanPublish($request, 'api-posts-publish');
        }

        $slug = Str::slug($data['slug'] ?? $data['title']) ?: 'article';
        if (Post::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $plain = trim(strip_tags(preg_replace('/[#*_`>~]+/u', ' ', $data['content_markdown']) ?? $data['content_markdown']));
        $wordCount = $plain === '' ? 0 : count(preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $readingTime = $data['reading_time_minutes'] ?? max(1, (int) ceil($wordCount / 200));

        $isPremium = (bool) ($data['is_premium'] ?? false);

        $post = Post::create([
            'slug' => $slug,
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'excerpt' => $data['excerpt'] ?? Str::limit(trim(strip_tags(Str::markdown($data['content_markdown']))), 200),
            'content_markdown' => $data['content_markdown'],
            'category' => $data['category'] ?? 'Stratégie & IA',
            'tags' => array_values(array_filter(array_map('strval', (array) ($data['tags'] ?? [])))),
            'cover_image' => $data['cover_image'] ?? null,
            'cover_image_alt' => $data['cover_image_alt'] ?? null,
            'cover_image_caption' => $data['cover_image_caption'] ?? null,
            'video_embed_url' => $data['video_embed_url'] ?? null,
            'reading_time_minutes' => $readingTime,
            'show_toc' => (bool) ($data['show_toc'] ?? true),
            'key_takeaways' => array_key_exists('key_takeaways', $data)
                ? $this->normalizeSimpleList($data['key_takeaways'], 'point')
                : null,
            'faq_items' => $data['faq_items'] ?? null,
            'related_course_id' => $data['related_course_id'] ?? null,
            'cta_title' => $data['cta_title'] ?? null,
            'cta_description' => $data['cta_description'] ?? null,
            'cta_button_label' => $data['cta_button_label'] ?? null,
            'cta_button_url' => $data['cta_button_url'] ?? null,
            'is_premium' => $isPremium,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'preview_paragraphs' => $data['preview_paragraphs'] ?? 2,
            'paywall_title' => $data['paywall_title'] ?? null,
            'paywall_benefits' => array_key_exists('paywall_benefits', $data)
                ? $this->normalizeSimpleList($data['paywall_benefits'], 'benefit')
                : null,
            'price_cents' => $isPremium ? (int) ($data['price_cents'] ?? 0) : 0,
            'price_xaf' => $isPremium ? (int) ($data['price_xaf'] ?? 0) : 0,
            'currency' => $data['currency'] ?? 'EUR',
            'focus_keyword' => $data['focus_keyword'] ?? null,
            'seo_keywords' => array_key_exists('seo_keywords', $data)
                ? array_values(array_filter(array_map('strval', (array) $data['seo_keywords'])))
                : null,
            'meta_title' => $data['meta_title'] ?? $data['title'].' | Zayn LONDJI',
            'meta_description' => $data['meta_description'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
            'og_image' => $data['og_image'] ?? null,
            'robots_noindex' => (bool) ($data['robots_noindex'] ?? false),
            'schema_type' => $data['schema_type'] ?? 'BlogPosting',
            'status' => $status,
            'published_via' => $data['published_via'] ?? 'api',
            'published_at' => $status === 'published'
                ? (filled($data['published_at'] ?? null) ? Carbon::parse((string) $data['published_at']) : now())
                : null,
            'author_id' => $request->user()?->id,
        ]);

        $this->auditMutation($request, 'create', 'post', $post->slug, [
            'status' => $post->status,
            'is_premium' => $post->is_premium,
        ]);

        return response()->json([
            'message' => 'Article créé avec succès.',
            'url' => route('blog.show', $post),
            'admin_url' => $this->adminUrl('posts', $post->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzePost($post)),
            'data' => $post,
        ], 201);
    }

    public function show(Request $request, Post $post, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        if (! $request->boolean('include_drafts')) {
            abort_unless(Post::published()->whereKey($post->getKey())->exists(), 404);
        }

        return response()->json([
            'url' => route('blog.show', $post),
            'admin_url' => $this->adminUrl('posts', $post->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzePost($post)),
            'data' => $post,
        ]);
    }

    public function update(Request $request, Post $post, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: true, ignoreId: $post->id));

        if (($data['status'] ?? null) === 'published') {
            $this->ensureCanPublish($request, 'api-posts-publish');
        }

        if (array_key_exists('slug', $data) && filled($data['slug'])) {
            $data['slug'] = Str::slug((string) $data['slug']) ?: $post->slug;
        }

        if (array_key_exists('key_takeaways', $data)) {
            $data['key_takeaways'] = $data['key_takeaways'] !== null
                ? $this->normalizeSimpleList($data['key_takeaways'], 'point')
                : null;
        }

        if (array_key_exists('paywall_benefits', $data)) {
            $data['paywall_benefits'] = $data['paywall_benefits'] !== null
                ? $this->normalizeSimpleList($data['paywall_benefits'], 'benefit')
                : null;
        }

        if (array_key_exists('tags', $data) && is_array($data['tags'])) {
            $data['tags'] = array_values(array_filter(array_map('strval', $data['tags'])));
        }

        if (array_key_exists('seo_keywords', $data) && is_array($data['seo_keywords'])) {
            $data['seo_keywords'] = array_values(array_filter(array_map('strval', $data['seo_keywords'])));
        }

        if (($data['status'] ?? null) === 'draft') {
            $data['published_at'] = null;
        } elseif (($data['status'] ?? null) === 'published') {
            $data['published_at'] = array_key_exists('published_at', $data)
                ? $data['published_at']
                : now();
        }

        $post->update($data);
        $fresh = $post->fresh();

        $this->auditMutation($request, 'update', 'post', $fresh->slug, [
            'status' => $fresh->status,
        ]);

        return response()->json([
            'message' => 'Article mis à jour.',
            'url' => route('blog.show', $fresh),
            'admin_url' => $this->adminUrl('posts', $fresh->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzePost($fresh)),
            'data' => $fresh,
        ]);
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        $slug = $post->slug;
        $post->delete();

        $this->auditMutation($request, 'delete', 'post', $slug);

        return response()->json(['message' => 'Article supprimé.']);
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
                Rule::unique('posts', 'slug')->ignore($ignoreId),
            ];
        }

        $stringOrObjectListItem = static function (string $key, int $max): Closure {
            return static function (string $attribute, mixed $value, Closure $fail) use ($key, $max): void {
                if (is_string($value)) {
                    if (trim($value) === '' || mb_strlen($value) > $max) {
                        $fail("Le champ {$attribute} doit être une chaîne non vide de {$max} caractères maximum.");
                    }

                    return;
                }

                if (is_array($value) && isset($value[$key]) && is_string($value[$key])) {
                    if (trim($value[$key]) === '' || mb_strlen($value[$key]) > $max) {
                        $fail("Le champ {$attribute}.{$key} doit être une chaîne non vide de {$max} caractères maximum.");
                    }

                    return;
                }

                $fail("Le champ {$attribute} doit être une chaîne ou un objet contenant la clé '{$key}'.");
            };
        };

        return [
            'title' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'slug' => $slugRules,
            'excerpt' => ['nullable', 'string', 'max:600'],
            'content_markdown' => [$isUpdate ? 'sometimes' : 'required', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'cover_image_alt' => ['nullable', 'string', 'max:255'],
            'cover_image_caption' => ['nullable', 'string', 'max:255'],
            'video_embed_url' => ['nullable', 'url', 'max:500'],
            'reading_time_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'show_toc' => ['nullable', 'boolean'],
            'key_takeaways' => ['nullable', 'array'],
            'key_takeaways.*' => [$stringOrObjectListItem('point', 500)],
            'faq_items' => ['nullable', 'array'],
            'faq_items.*.question' => ['required', 'string', 'max:255'],
            'faq_items.*.answer' => ['required', 'string', 'max:3000'],
            'related_course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'cta_title' => ['nullable', 'string', 'max:255'],
            'cta_description' => ['nullable', 'string', 'max:1000'],
            'cta_button_label' => ['nullable', 'string', 'max:120'],
            'cta_button_url' => ['nullable', 'url', 'max:500'],
            'is_premium' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'price_cents' => ['nullable', 'integer', 'min:0'],
            'price_xaf' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'max:8'],
            'preview_paragraphs' => ['nullable', 'integer', 'min:1', 'max:8'],
            'paywall_title' => ['nullable', 'string', 'max:255'],
            'paywall_benefits' => ['nullable', 'array'],
            'paywall_benefits.*' => [$stringOrObjectListItem('benefit', 500)],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:140'],
            'seo_keywords' => ['nullable', 'array'],
            'seo_keywords.*' => ['string', 'max:140'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'robots_noindex' => ['nullable', 'boolean'],
            'schema_type' => ['nullable', 'in:BlogPosting,Article,HowTo,NewsArticle'],
            'status' => [$isUpdate ? 'sometimes' : 'nullable', 'in:draft,published'],
            'published_via' => ['nullable', 'string', 'max:30'],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
