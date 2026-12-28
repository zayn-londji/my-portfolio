<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $posts = Post::published()
            ->latest('published_at')
            ->latest('id')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json($posts);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:600'],
            'content_markdown' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'cover_image_alt' => ['nullable', 'string', 'max:255'],
            'reading_time_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'show_toc' => ['nullable', 'boolean'],
            'key_takeaways' => ['nullable', 'array'],
            'faq_items' => ['nullable', 'array'],
            'is_premium' => ['nullable', 'boolean'],
            'price_cents' => ['nullable', 'integer', 'min:0'],
            'price_xaf' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'max:8'],
            'focus_keyword' => ['nullable', 'string', 'max:140'],
            'seo_keywords' => ['nullable', 'array'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'schema_type' => ['nullable', 'in:BlogPosting,Article,HowTo,NewsArticle'],
            'status' => ['nullable', 'in:draft,published'],
            'published_via' => ['nullable', 'string', 'max:30'],
            'published_at' => ['nullable', 'date'],
        ]);

        $slug = Str::slug($data['slug'] ?? $data['title']);
        if (Post::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $wordCount = str_word_count(strip_tags($data['content_markdown']));
        $readingTime = $data['reading_time_minutes'] ?? max(1, (int) ceil($wordCount / 200));
        $status = $data['status'] ?? 'published';

        $post = Post::create([
            'slug' => $slug,
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'excerpt' => $data['excerpt'] ?? Str::limit(trim(strip_tags(Str::markdown($data['content_markdown']))), 200),
            'content_markdown' => $data['content_markdown'],
            'category' => $data['category'] ?? 'Stratégie & IA',
            'tags' => $data['tags'] ?? [],
            'cover_image' => $data['cover_image'] ?? null,
            'cover_image_alt' => $data['cover_image_alt'] ?? null,
            'reading_time_minutes' => $readingTime,
            'show_toc' => (bool) ($data['show_toc'] ?? true),
            'key_takeaways' => $data['key_takeaways'] ?? null,
            'faq_items' => $data['faq_items'] ?? null,
            'is_premium' => (bool) ($data['is_premium'] ?? false),
            'price_cents' => (int) ($data['price_cents'] ?? 0),
            'price_xaf' => (int) ($data['price_xaf'] ?? 0),
            'currency' => $data['currency'] ?? 'EUR',
            'focus_keyword' => $data['focus_keyword'] ?? null,
            'seo_keywords' => $data['seo_keywords'] ?? null,
            'meta_title' => $data['meta_title'] ?? $data['title'].' | Zayn LONDJI',
            'meta_description' => $data['meta_description'] ?? null,
            'schema_type' => $data['schema_type'] ?? 'BlogPosting',
            'status' => $status,
            'published_via' => $data['published_via'] ?? 'api',
            'published_at' => $status === 'published' ? ($data['published_at'] ?? now()) : null,
            'author_id' => $request->user()?->id,
        ]);

        return response()->json([
            'message' => 'Article créé avec succès.',
            'url' => route('blog.show', $post),
            'data' => $post,
        ], 201);
    }

    public function show(Post $post): JsonResponse
    {
        abort_unless(Post::published()->whereKey($post->getKey())->exists(), 404);

        return response()->json(['data' => $post]);
    }

    public function update(Request $request, Post $post): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:600'],
            'content_markdown' => ['sometimes', 'string'],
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
            'key_takeaways.*.point' => ['required', 'string', 'max:500'],
            'faq_items' => ['nullable', 'array'],
            'faq_items.*.question' => ['required', 'string', 'max:255'],
            'faq_items.*.answer' => ['required', 'string', 'max:3000'],
            'related_course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'cta_title' => ['nullable', 'string', 'max:255'],
            'cta_description' => ['nullable', 'string', 'max:1000'],
            'cta_button_label' => ['nullable', 'string', 'max:120'],
            'cta_button_url' => ['nullable', 'url', 'max:500'],
            'is_premium' => ['nullable', 'boolean'],
            'price_cents' => ['nullable', 'integer', 'min:0'],
            'price_xaf' => ['nullable', 'integer', 'min:0'],
            'preview_paragraphs' => ['nullable', 'integer', 'min:1', 'max:8'],
            'paywall_title' => ['nullable', 'string', 'max:255'],
            'paywall_benefits' => ['nullable', 'array'],
            'paywall_benefits.*.benefit' => ['required', 'string', 'max:500'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:140'],
            'seo_keywords' => ['nullable', 'array'],
            'seo_keywords.*' => ['string', 'max:140'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'robots_noindex' => ['nullable', 'boolean'],
            'schema_type' => ['nullable', 'in:BlogPosting,Article,HowTo,NewsArticle'],
            'status' => ['sometimes', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'published_via' => ['nullable', 'string', 'max:30'],
        ]);

        if (($data['status'] ?? null) === 'draft') {
            $data['published_at'] = null;
        } elseif (($data['status'] ?? null) === 'published') {
            $data['published_at'] = array_key_exists('published_at', $data)
                ? $data['published_at']
                : now();
        }

        $post->update($data);

        return response()->json([
            'message' => 'Article mis à jour.',
            'url' => route('blog.show', $post),
            'data' => $post->fresh(),
        ]);
    }

    public function destroy(Post $post): JsonResponse
    {
        $post->delete();

        return response()->json(['message' => 'Article supprimé.']);
    }
}
