<?php

namespace Tests\Feature;

use App\Livewire\CoursePlayer;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\LessonProgress;
use App\Models\User;
use App\Models\UserAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MemberAreaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_member_login(): void
    {
        $this->get('/mon-espace')->assertRedirect('/connexion');
    }

    public function test_member_can_register_and_access_dashboard_and_profile(): void
    {
        $response = $this->post('/inscription', [
            'name' => 'Test Internaute',
            'email' => 'internaute-test@example.com',
            'country' => 'Cameroun',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect('/mon-espace');

        $this->get('/mon-espace')->assertOk()->assertSee('Test Internaute');
        $this->get('/mon-espace/profil')->assertOk()->assertSee('Mon profil');
    }

    public function test_member_can_enroll_in_free_course_and_track_lesson_progress(): void
    {
        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        $freeCourse = Course::published()->where('price_cents', 0)->where('price_xaf', 0)->firstOrFail();
        $firstLesson = $freeCourse->lessons()->orderBy('sort_order')->firstOrFail();

        $this->actingAs($member)
            ->post(route('member.courses.enroll-free', $freeCourse))
            ->assertRedirect(route('member.courses.learn', $freeCourse));

        $this->assertTrue($member->fresh()->hasAccessTo('course', $freeCourse->id));

        $this->actingAs($member)
            ->get(route('member.courses.learn', $freeCourse))
            ->assertOk()
            ->assertSee($freeCourse->title);

        Livewire::actingAs($member)
            ->test(CoursePlayer::class, ['course' => $freeCourse])
            ->call('toggleComplete', $firstLesson->id)
            ->assertSet('completedLessonIds', [$firstLesson->id])
            ->set('personalNotes', 'Mettre à jour la fiche Google Business dès lundi.')
            ->call('savePersonalNotes')
            ->assertSet('notesSaved', true)
            ->set('reviewRating', 5)
            ->set('reviewComment', 'Formation super claire, concrète et directement applicable !')
            ->call('submitReview')
            ->assertSet('reviewSaved', true);

        $this->assertTrue(
            LessonProgress::where('user_id', $member->id)
                ->where('course_lesson_id', $firstLesson->id)
                ->whereNotNull('completed_at')
                ->where('personal_notes', 'Mettre à jour la fiche Google Business dès lundi.')
                ->exists()
        );

        $this->assertTrue(
            CourseReview::where('course_id', $freeCourse->id)
                ->where('user_id', $member->id)
                ->where('rating', 5)
                ->exists()
        );
    }

    public function test_member_cannot_open_paid_course_without_access(): void
    {
        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);
        $paidCourse = Course::published()->where('price_cents', '>', 0)->firstOrFail();

        $this->actingAs($member)
            ->get(route('member.courses.learn', $paidCourse))
            ->assertRedirect(route('courses.show', $paidCourse));
    }

    public function test_paid_course_resources_require_access_and_download_from_private_storage(): void
    {
        Storage::fake('local');

        $course = Course::create([
            'slug' => 'paid-resources-test',
            'title' => 'Formation payante avec supports',
            'description' => 'Description',
            'price_cents' => 1000,
            'price_xaf' => 0,
            'is_published' => true,
            'resources' => [
                ['label' => 'Support global', 'file_path' => 'course-resources/global.pdf'],
            ],
        ]);
        $lesson = $course->lessons()->create([
            'module_title' => 'Module 1',
            'title' => 'Leçon 1',
            'duration_minutes' => 10,
            'sort_order' => 1,
            'resources' => [
                ['label' => 'Support de leçon', 'file_path' => 'course-resources/lesson.pdf'],
            ],
        ]);

        Storage::disk('local')->put('course-resources/global.pdf', 'global content');
        Storage::disk('local')->put('course-resources/lesson.pdf', 'lesson content');

        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);

        $this->actingAs($member)
            ->get(route('member.courses.resources.download', [$course, 0]))
            ->assertForbidden();

        UserAccess::create([
            'user_id' => $member->id,
            'accessable_type' => 'course',
            'accessable_id' => $course->id,
            'source' => 'test',
            'granted_at' => now(),
        ]);

        $this->actingAs($member)
            ->get(route('member.courses.resources.download', [$course, 0]))
            ->assertDownload('global.pdf');

        $this->actingAs($member)
            ->get(route('member.courses.lessons.resources.download', [$course, $lesson, 0]))
            ->assertDownload('lesson.pdf');
    }
}
