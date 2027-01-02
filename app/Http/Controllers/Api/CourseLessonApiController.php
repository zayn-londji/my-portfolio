<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithContentApi;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourseLessonApiController extends Controller
{
    use InteractsWithContentApi;

    public function index(Course $course): JsonResponse
    {
        return response()->json([
            'data' => $course->lessons()->get(),
        ]);
    }

    public function show(Course $course, CourseLesson $lesson): JsonResponse
    {
        return response()->json([
            'data' => $lesson,
        ]);
    }

    public function store(Request $request, Course $course): JsonResponse
    {
        $data = $request->validate([
            'module_title' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'content_markdown' => ['nullable', 'string'],
            'resources' => ['nullable', 'array'],
            'resources.*.label' => ['required', 'string', 'max:255'],
            'resources.*.url' => ['nullable', 'url', 'max:500'],
            'resources.*.file_path' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'is_free_preview' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $baseSlug = Str::slug($data['slug'] ?? $data['title']) ?: 'lecon';
        $slug = $baseSlug;
        while ($course->lessons()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.Str::lower(Str::random(4));
        }

        $sortOrder = isset($data['sort_order'])
            ? (int) $data['sort_order']
            : ((int) $course->lessons()->max('sort_order')) + 1;

        $lesson = $course->lessons()->create([
            'module_title' => $data['module_title'],
            'title' => $data['title'],
            'slug' => $slug,
            'video_url' => $data['video_url'] ?? null,
            'content_markdown' => $data['content_markdown'] ?? null,
            'resources' => $data['resources'] ?? [],
            'duration_minutes' => (int) ($data['duration_minutes'] ?? 0),
            'is_free_preview' => (bool) ($data['is_free_preview'] ?? false),
            'sort_order' => $sortOrder,
        ]);

        $this->auditMutation($request, 'create', 'course_lesson', $lesson->id, [
            'course' => $course->slug,
            'lesson_slug' => $lesson->slug,
        ]);

        return response()->json([
            'message' => 'Leçon créée avec succès.',
            'data' => $lesson,
        ], 201);
    }

    public function update(Request $request, Course $course, CourseLesson $lesson): JsonResponse
    {
        $data = $request->validate([
            'module_title' => ['sometimes', 'string', 'max:255'],
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('course_lessons', 'slug')
                    ->where('course_id', $course->id)
                    ->ignore($lesson->id),
            ],
            'video_url' => ['nullable', 'url', 'max:500'],
            'content_markdown' => ['nullable', 'string'],
            'resources' => ['nullable', 'array'],
            'resources.*.label' => ['required', 'string', 'max:255'],
            'resources.*.url' => ['nullable', 'url', 'max:500'],
            'resources.*.file_path' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'is_free_preview' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        if (array_key_exists('slug', $data) && filled($data['slug'])) {
            $data['slug'] = Str::slug((string) $data['slug']) ?: $lesson->slug;
        }

        $lesson->update($data);

        $this->auditMutation($request, 'update', 'course_lesson', $lesson->id, [
            'course' => $course->slug,
        ]);

        return response()->json([
            'message' => 'Leçon mise à jour.',
            'data' => $lesson->fresh(),
        ]);
    }

    public function destroy(Request $request, Course $course, CourseLesson $lesson): JsonResponse
    {
        $lessonId = $lesson->id;
        $lesson->delete();

        $this->auditMutation($request, 'delete', 'course_lesson', $lessonId, [
            'course' => $course->slug,
        ]);

        return response()->json([
            'message' => 'Leçon supprimée.',
        ]);
    }

    public function reorder(Request $request, Course $course): JsonResponse
    {
        $validated = $request->validate([
            'lesson_ids' => ['required', 'array', 'min:1'],
            'lesson_ids.*' => ['integer', 'distinct'],
        ]);

        $ids = array_map('intval', $validated['lesson_ids']);
        $existingIds = $course->lessons()->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $foreignIds = array_values(array_diff($ids, $existingIds));
        if ($foreignIds !== []) {
            return response()->json([
                'message' => 'Certaines leçons n’appartiennent pas à cette formation.',
                'errors' => [
                    'lesson_ids' => ['ID(s) de leçon invalide(s) pour cette formation : '.implode(', ', $foreignIds)],
                ],
            ], 422);
        }

        DB::transaction(function () use ($course, $ids): void {
            foreach ($ids as $index => $lessonId) {
                $course->lessons()->whereKey($lessonId)->update(['sort_order' => $index + 1]);
            }
        });

        $this->auditMutation($request, 'reorder', 'course_lesson', $course->slug, [
            'order' => $ids,
        ]);

        return response()->json([
            'message' => 'Ordre des leçons mis à jour.',
            'data' => $course->lessons()->get(),
        ]);
    }
}
