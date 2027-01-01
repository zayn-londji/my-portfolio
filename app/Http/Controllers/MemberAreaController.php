<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\LessonProgress;
use App\Models\Post;
use App\Models\UserAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberAreaController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();

        $unlockedCourseIds = $user->is_admin
            ? Course::published()->pluck('id')->all()
            : $user->accesses()->where('accessable_type', 'course')->pluck('accessable_id')->all();

        $unlockedPostIds = $user->is_admin
            ? Post::published()->where('is_premium', true)->pluck('id')->all()
            : $user->accesses()->where('accessable_type', 'post')->pluck('accessable_id')->all();

        $myCourses = Course::published()
            ->whereIn('id', $unlockedCourseIds)
            ->withCount('lessons')
            ->get();

        $completedByCourse = LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->join('course_lessons', 'course_lessons.id', '=', 'lesson_progress.course_lesson_id')
            ->selectRaw('course_lessons.course_id, COUNT(*) as completed_count')
            ->groupBy('course_lessons.course_id')
            ->pluck('completed_count', 'course_id');

        $freeCourses = Course::published()
            ->where('price_cents', 0)
            ->where('price_xaf', 0)
            ->whereNotIn('id', $unlockedCourseIds)
            ->withCount('lessons')
            ->get();

        $myPosts = Post::published()
            ->whereIn('id', $unlockedPostIds)
            ->latest('published_at')
            ->get();

        $orders = $user->orders()->latest()->get();

        $cvStudioEnabled = $user->canUseCvStudio();
        $myResumes = $cvStudioEnabled
            ? $user->resumes()->latest('updated_at')->take(3)->get()
            : collect();
        $totalResumesCount = $cvStudioEnabled
            ? $user->resumes()->count()
            : 0;
        $remainingCvSlots = $cvStudioEnabled
            ? $user->remainingCvSlots()
            : 0;

        return view('member.dashboard', compact(
            'user',
            'myCourses',
            'completedByCourse',
            'freeCourses',
            'myPosts',
            'orders',
            'cvStudioEnabled',
            'myResumes',
            'totalResumesCount',
            'remainingCvSlots',
        ));
    }

    public function enrollFree(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);

        if (! $course->isFree()) {
            return redirect()->route('courses.show', $course)
                ->with('status', 'Cette formation est payante. Choisissez une option de paiement.');
        }

        UserAccess::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'accessable_type' => 'course',
                'accessable_id' => $course->id,
            ],
            [
                'source' => 'free',
                'granted_at' => now(),
            ]
        );

        return redirect()->route('member.courses.learn', $course)
            ->with('status', 'Formation gratuite ajoutée à votre espace ! Bon apprentissage.');
    }

    public function learn(Request $request, Course $course): View|RedirectResponse
    {
        abort_unless($course->is_published, 404);

        $user = $request->user();

        if (! $user->hasAccessTo('course', $course->id)) {
            if ($course->isFree()) {
                if (! $user->is_admin && ! $user->hasVerifiedEmail()) {
                    return redirect()->route('verification.notice')
                        ->with('warning', 'Confirmez votre adresse email pour rejoindre cette formation gratuite.');
                }

                UserAccess::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'accessable_type' => 'course',
                        'accessable_id' => $course->id,
                    ],
                    [
                        'source' => 'free',
                        'granted_at' => now(),
                    ]
                );
            } else {
                return redirect()->route('courses.show', $course)
                    ->with('error', 'Vous devez débloquer cette formation pour accéder au lecteur complet.');
            }
        }

        return view('member.learn', compact('course'));
    }

    public function downloadCourseResource(Request $request, Course $course, int $resourceIndex): StreamedResponse
    {
        $this->authorizeCourseResourceDownload($request, $course);

        return $this->downloadCourseFile($course->resources[$resourceIndex]['file_path'] ?? null);
    }

    public function downloadLessonResource(
        Request $request,
        Course $course,
        CourseLesson $lesson,
        int $resourceIndex
    ): StreamedResponse {
        abort_unless($lesson->course_id === $course->id, 404);
        $this->authorizeCourseResourceDownload($request, $course);

        return $this->downloadCourseFile($lesson->resources[$resourceIndex]['file_path'] ?? null);
    }

    public function profile(Request $request): View
    {
        return view('member.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $wantsPasswordChange = filled($request->input('password'));

        if ($wantsPasswordChange && ! $user->is_admin && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('warning', 'Confirmez votre adresse email avant de modifier votre mot de passe.');
        }

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:80'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ];

        if ($wantsPasswordChange && $user->hasPassword()) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validate($rules);

        $user->name = $validated['name'];
        $user->phone = $validated['phone'] ?? null;
        $user->country = $validated['country'] ?? null;

        if ($wantsPasswordChange) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('status', 'Votre profil a bien été mis à jour.');
    }

    private function authorizeCourseResourceDownload(Request $request, Course $course): void
    {
        abort_unless($course->is_published, 404);
        abort_unless(
            $course->isFree() || $request->user()->hasAccessTo('course', $course->id),
            403
        );
    }

    private function downloadCourseFile(mixed $path): StreamedResponse
    {
        abort_unless(
            is_string($path)
            && str_starts_with($path, 'course-resources/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\'),
            404
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, basename($path));
    }
}
