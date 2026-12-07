<?php

namespace App\Livewire;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseReview;
use App\Models\LessonProgress;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Component;

class CoursePlayer extends Component
{
    public Course $course;

    public ?int $activeLessonId = null;

    /** @var array<int, int> */
    public array $completedLessonIds = [];

    public string $personalNotes = '';

    public bool $notesSaved = false;

    public int $reviewRating = 5;

    public string $reviewComment = '';

    public bool $reviewSaved = false;

    public function mount(Course $course): void
    {
        $this->course = $course;
        $lessons = $this->course->lessons()->orderBy('sort_order')->get();

        $this->completedLessonIds = LessonProgress::query()
            ->where('user_id', auth()->id())
            ->whereIn('course_lesson_id', $lessons->pluck('id'))
            ->whereNotNull('completed_at')
            ->pluck('course_lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $firstUnfinished = $lessons->first(fn (CourseLesson $l) => ! in_array($l->id, $this->completedLessonIds, true));
        $this->activeLessonId = ($firstUnfinished ?? $lessons->first())?->id;

        $this->loadPersonalNotes();
        $this->loadExistingReview();
    }

    protected function loadPersonalNotes(): void
    {
        $this->notesSaved = false;

        if (! $this->activeLessonId) {
            $this->personalNotes = '';

            return;
        }

        $this->personalNotes = (string) (LessonProgress::query()
            ->where('user_id', auth()->id())
            ->where('course_lesson_id', $this->activeLessonId)
            ->value('personal_notes') ?? '');
    }

    protected function loadExistingReview(): void
    {
        $existing = CourseReview::query()
            ->where('course_id', $this->course->id)
            ->where('user_id', auth()->id())
            ->first();

        if ($existing) {
            $this->reviewRating = $existing->rating;
            $this->reviewComment = $existing->comment;
        }
    }

    public function selectLesson(int $lessonId): void
    {
        if ($this->course->lessons()->whereKey($lessonId)->exists()) {
            $this->activeLessonId = $lessonId;
            $this->loadPersonalNotes();
        }
    }

    public function savePersonalNotes(): void
    {
        if (! $this->activeLessonId) {
            return;
        }

        LessonProgress::updateOrCreate(
            [
                'user_id' => auth()->id(),
                'course_lesson_id' => $this->activeLessonId,
            ],
            [
                'personal_notes' => $this->personalNotes,
            ]
        );

        $this->notesSaved = true;
    }

    public function toggleComplete(int $lessonId): void
    {
        if (! $this->course->lessons()->whereKey($lessonId)->exists()) {
            return;
        }

        $existing = LessonProgress::query()
            ->where('user_id', auth()->id())
            ->where('course_lesson_id', $lessonId)
            ->first();

        if ($existing && $existing->completed_at !== null) {
            $existing->forceFill(['completed_at' => null])->save();
            $this->completedLessonIds = array_values(array_diff($this->completedLessonIds, [$lessonId]));
        } else {
            LessonProgress::updateOrCreate(
                [
                    'user_id' => auth()->id(),
                    'course_lesson_id' => $lessonId,
                ],
                [
                    'completed_at' => now(),
                ]
            );
            if (! in_array($lessonId, $this->completedLessonIds, true)) {
                $this->completedLessonIds[] = $lessonId;
            }
        }
    }

    public function completeAndNext(): void
    {
        if (! $this->activeLessonId) {
            return;
        }

        if (! in_array($this->activeLessonId, $this->completedLessonIds, true)) {
            $this->toggleComplete($this->activeLessonId);
        }

        $orderedIds = $this->course->lessons()->orderBy('sort_order')->pluck('id')->all();
        $currentIndex = array_search($this->activeLessonId, $orderedIds, true);

        if ($currentIndex !== false && isset($orderedIds[$currentIndex + 1])) {
            $this->activeLessonId = (int) $orderedIds[$currentIndex + 1];
            $this->loadPersonalNotes();
        }
    }

    public function submitReview(): void
    {
        $this->validate([
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewComment' => ['required', 'string', 'min:10', 'max:1500'],
        ], [
            'reviewComment.required' => 'Merci de partager quelques mots sur votre expérience.',
            'reviewComment.min' => 'Votre avis doit contenir au moins 10 caractères.',
        ]);

        CourseReview::updateOrCreate(
            [
                'course_id' => $this->course->id,
                'user_id' => auth()->id(),
            ],
            [
                'rating' => $this->reviewRating,
                'comment' => trim($this->reviewComment),
                'is_approved' => true,
            ]
        );

        $this->reviewSaved = true;
    }

    public static function embedUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1].'?rel=0';
        }

        if (preg_match('/vimeo\.com\/(\d+)/', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return $url;
    }

    public function render(): View
    {
        /** @var Collection<int, CourseLesson> $lessons */
        $lessons = $this->course->lessons()->orderBy('sort_order')->get();
        $groupedModules = $lessons->groupBy('module_title');
        $activeLesson = $lessons->firstWhere('id', $this->activeLessonId) ?? $lessons->first();

        $totalCount = $lessons->count();
        $completedCount = count(array_intersect($lessons->pluck('id')->all(), $this->completedLessonIds));
        $progressPercent = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0;

        return view('livewire.course-player', [
            'lessons' => $lessons,
            'groupedModules' => $groupedModules,
            'activeLesson' => $activeLesson,
            'embedUrl' => self::embedUrl($activeLesson?->video_url),
            'totalCount' => $totalCount,
            'completedCount' => $completedCount,
            'progressPercent' => $progressPercent,
        ]);
    }
}
