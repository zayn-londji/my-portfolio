<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithContentApi;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\ContentSeoAnalyzer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourseApiController extends Controller
{
    use InteractsWithContentApi;

    private const ALLOWED_LEVELS = [
        'Débutant',
        'Intermédiaire',
        'Avancé',
        'Tous niveaux',
        'Créatif & Stratégique',
    ];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:all,published,draft'],
            'level' => ['nullable', 'string', 'max:80'],
            'search' => ['nullable', 'string', 'max:160'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $status = $validated['status'] ?? 'all';

        $query = Course::query()->withCount('lessons');

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        if (filled($validated['level'] ?? null)) {
            $query->where('level', (string) $validated['level']);
        }

        if (filled($validated['search'] ?? null)) {
            $term = '%'.trim((string) $validated['search']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('title', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('subtitle', 'like', $term);
            });
        }

        $items = $query->latest('id')->paginate($validated['per_page'] ?? 20);

        return response()->json($items);
    }

    public function store(Request $request, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: false));

        $isPublished = (bool) ($data['is_published'] ?? false);
        if ($isPublished) {
            $this->ensureCanPublish($request, 'api-content-publish');
        }

        $slug = Str::slug($data['slug'] ?? $data['title']) ?: 'formation';
        if (Course::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $inlineLessons = (array) ($data['lessons'] ?? []);

        $course = DB::transaction(function () use ($data, $slug, $isPublished, $inlineLessons): Course {
            $created = Course::create([
                'slug' => $slug,
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'description' => $data['description'],
                'course_notes_markdown' => $data['course_notes_markdown'] ?? null,
                'level' => $data['level'] ?? 'Intermédiaire',
                'duration_label' => $data['duration_label'] ?? null,
                'price_cents' => (int) ($data['price_cents'] ?? 0),
                'price_xaf' => (int) ($data['price_xaf'] ?? 0),
                'currency' => $data['currency'] ?? 'EUR',
                'cover_image' => $data['cover_image'] ?? null,
                'promo_video_url' => $data['promo_video_url'] ?? null,
                'highlights' => array_values(array_filter(array_map('strval', (array) ($data['highlights'] ?? [])))),
                'resources' => $data['resources'] ?? [],
                'modules' => $data['modules'] ?? [],
                'is_published' => $isPublished,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'focus_keyword' => $data['focus_keyword'] ?? null,
                'canonical_url' => $data['canonical_url'] ?? null,
                'og_image' => $data['og_image'] ?? null,
                'robots_noindex' => (bool) ($data['robots_noindex'] ?? false),
            ]);

            $usedSlugs = [];
            foreach ($inlineLessons as $idx => $lesson) {
                $baseSlug = Str::slug((string) ($lesson['slug'] ?? $lesson['title'])) ?: 'lecon-'.($idx + 1);
                $lessonSlug = $baseSlug;
                $suffix = 2;
                while (in_array($lessonSlug, $usedSlugs, true)) {
                    $lessonSlug = $baseSlug.'-'.$suffix++;
                }
                $usedSlugs[] = $lessonSlug;

                $created->lessons()->create([
                    'module_title' => (string) $lesson['module_title'],
                    'title' => (string) $lesson['title'],
                    'slug' => $lessonSlug,
                    'video_url' => $lesson['video_url'] ?? null,
                    'content_markdown' => $lesson['content_markdown'] ?? null,
                    'resources' => $lesson['resources'] ?? [],
                    'duration_minutes' => (int) ($lesson['duration_minutes'] ?? 0),
                    'is_free_preview' => (bool) ($lesson['is_free_preview'] ?? false),
                    'sort_order' => isset($lesson['sort_order']) ? (int) $lesson['sort_order'] : ($idx + 1),
                ]);
            }

            return $created;
        });

        $course->load('lessons');

        $this->auditMutation($request, 'create', 'course', $course->slug, [
            'is_published' => $course->is_published,
            'lessons_count' => $course->lessons->count(),
        ]);

        return response()->json([
            'message' => 'Formation créée avec succès.',
            'url' => route('courses.show', $course),
            'admin_url' => $this->adminUrl('courses', $course->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzeCourse($course)),
            'data' => $course,
        ], 201);
    }

    public function show(Course $course, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        $course->load('lessons');

        return response()->json([
            'url' => route('courses.show', $course),
            'admin_url' => $this->adminUrl('courses', $course->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzeCourse($course)),
            'data' => $course,
        ]);
    }

    public function update(Request $request, Course $course, ContentSeoAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validate($this->rules(isUpdate: true, ignoreId: $course->id));

        if ($request->has('is_published') && $request->boolean('is_published') && ! $course->is_published) {
            $this->ensureCanPublish($request, 'api-content-publish');
        }

        if (array_key_exists('slug', $data) && filled($data['slug'])) {
            $data['slug'] = Str::slug((string) $data['slug']) ?: $course->slug;
        }

        if (array_key_exists('highlights', $data) && is_array($data['highlights'])) {
            $data['highlights'] = array_values(array_filter(array_map('strval', $data['highlights'])));
        }

        unset($data['lessons']);

        $course->update($data);
        $fresh = $course->fresh('lessons');

        $this->auditMutation($request, 'update', 'course', $fresh->slug, [
            'is_published' => $fresh->is_published,
        ]);

        return response()->json([
            'message' => 'Formation mise à jour.',
            'url' => route('courses.show', $fresh),
            'admin_url' => $this->adminUrl('courses', $fresh->id),
            'seo_summary' => $this->summarizeSeo($analyzer->analyzeCourse($fresh)),
            'data' => $fresh,
        ]);
    }

    public function destroy(Request $request, Course $course): JsonResponse
    {
        $slug = $course->slug;
        $course->delete();

        $this->auditMutation($request, 'delete', 'course', $slug);

        return response()->json(['message' => 'Formation supprimée.']);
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
                Rule::unique('courses', 'slug')->ignore($ignoreId),
            ];
        }

        $rules = [
            'title' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'slug' => $slugRules,
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => [$isUpdate ? 'sometimes' : 'required', 'string'],
            'course_notes_markdown' => ['nullable', 'string'],
            'level' => ['nullable', Rule::in(self::ALLOWED_LEVELS)],
            'duration_label' => ['nullable', 'string', 'max:100'],
            'price_cents' => ['nullable', 'integer', 'min:0'],
            'price_xaf' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'max:8'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'promo_video_url' => ['nullable', 'url', 'max:500'],
            'highlights' => ['nullable', 'array'],
            'highlights.*' => ['string', 'max:255'],
            'resources' => ['nullable', 'array'],
            'resources.*.label' => ['required', 'string', 'max:255'],
            'resources.*.type' => ['nullable', 'string', 'max:60'],
            'resources.*.url' => ['nullable', 'url', 'max:500'],
            'resources.*.file_path' => ['nullable', 'string', 'max:500'],
            'modules' => ['nullable', 'array'],
            'is_published' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:160'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'robots_noindex' => ['nullable', 'boolean'],
        ];

        if (! $isUpdate) {
            $rules['lessons'] = ['nullable', 'array'];
            $rules['lessons.*.module_title'] = ['required', 'string', 'max:255'];
            $rules['lessons.*.title'] = ['required', 'string', 'max:255'];
            $rules['lessons.*.slug'] = ['nullable', 'string', 'max:255'];
            $rules['lessons.*.video_url'] = ['nullable', 'url', 'max:500'];
            $rules['lessons.*.content_markdown'] = ['nullable', 'string'];
            $rules['lessons.*.resources'] = ['nullable', 'array'];
            $rules['lessons.*.resources.*.label'] = ['required', 'string', 'max:255'];
            $rules['lessons.*.resources.*.url'] = ['nullable', 'url', 'max:500'];
            $rules['lessons.*.resources.*.file_path'] = ['nullable', 'string', 'max:500'];
            $rules['lessons.*.duration_minutes'] = ['nullable', 'integer', 'min:0', 'max:1440'];
            $rules['lessons.*.is_free_preview'] = ['nullable', 'boolean'];
            $rules['lessons.*.sort_order'] = ['nullable', 'integer', 'min:0'];
        }

        return $rules;
    }
}
