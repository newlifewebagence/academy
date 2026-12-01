<?php

namespace Tests\Feature;

use App\Livewire\Instructor\CourseEditor;
use App\Livewire\Student\LessonPlayer;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    private function courseWithLessons(User $owner, bool $previewFirst = false): array
    {
        $course = Course::create([
            'user_id' => $owner->id, 'title' => 'Cours test', 'slug' => 'cours-test',
            'level' => 'debutant', 'price' => 0, 'status' => 'published', 'published_at' => now(),
        ]);
        $section = $course->sections()->create(['title' => 'Module 1', 'position' => 1]);
        $lessons = collect([1, 2])->map(fn ($i) => $section->lessons()->create([
            'title' => "Leçon $i", 'video_provider' => 'youtube', 'video_url' => 'https://youtu.be/abcDEF1234'.$i,
            'video_id' => 'abcDEF1234'.$i, 'position' => $i, 'is_preview' => $previewFirst && $i === 1,
        ]));

        return [$course, $lessons];
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/mon-espace')->assertRedirect('/connexion');
        $this->get('/admin')->assertRedirect('/connexion');
    }

    public function test_students_cannot_open_admin_or_instructor_spaces(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/utilisateurs')->assertForbidden();
        $this->get('/formateur')->assertForbidden();
    }

    public function test_instructors_cannot_open_admin_space(): void
    {
        $this->actingAs(User::factory()->formateur()->create())->get('/admin/utilisateurs')->assertForbidden();
    }

    public function test_instructor_cannot_edit_another_instructors_course(): void
    {
        [$course] = $this->courseWithLessons(User::factory()->formateur()->create());

        $this->actingAs(User::factory()->formateur()->create())
            ->get(route('formateur.courses.edit', $course))->assertForbidden();
    }

    public function test_non_enrolled_student_cannot_watch_a_lesson(): void
    {
        [$course, $lessons] = $this->courseWithLessons(User::factory()->formateur()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('lessons.show', [$course, $lessons[0]]))->assertForbidden();
    }

    public function test_preview_lesson_is_open_to_any_logged_in_user(): void
    {
        [$course, $lessons] = $this->courseWithLessons(User::factory()->formateur()->create(), previewFirst: true);
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('lessons.show', [$course, $lessons[0]]))->assertOk();
        $this->actingAs($student)->get(route('lessons.show', [$course, $lessons[1]]))->assertForbidden();
    }

    public function test_lesson_must_belong_to_the_course_in_the_url(): void
    {
        $owner = User::factory()->formateur()->create();
        [$course] = $this->courseWithLessons($owner);
        $other = Course::create(['user_id' => $owner->id, 'title' => 'Autre', 'slug' => 'autre', 'status' => 'published']);
        $foreign = $other->sections()->create(['title' => 'S'])->lessons()->create([
            'title' => 'X', 'video_provider' => 'youtube', 'video_url' => 'https://youtu.be/abcDEF12345', 'video_id' => 'abcDEF12345',
        ]);

        $this->actingAs($owner)->get(route('lessons.show', [$course, $foreign]))->assertNotFound();
    }

    public function test_enrolled_student_completes_lessons_and_the_course(): void
    {
        [$course, $lessons] = $this->courseWithLessons(User::factory()->formateur()->create());
        $student = User::factory()->create();
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'enrolled_at' => now()]);

        $this->actingAs($student)->get(route('lessons.show', [$course, $lessons[0]]))
            ->assertOk()->assertSee('youtube-nocookie.com/embed/abcDEF12341', false);

        Livewire::actingAs($student)->test(LessonPlayer::class, ['course' => $course, 'lesson' => $lessons[0]])
            ->call('complete')
            ->assertRedirect(route('lessons.show', [$course, $lessons[1]]));

        Livewire::actingAs($student)->test(LessonPlayer::class, ['course' => $course, 'lesson' => $lessons[1]])
            ->call('complete')
            ->assertRedirect(route('etudiant.dashboard'));

        $this->assertSame(100, $course->progressFor($student));
        $this->assertNotNull(Enrollment::where('user_id', $student->id)->value('completed_at'));
    }

    public function test_instructor_adds_a_lesson_from_a_youtube_link(): void
    {
        $owner = User::factory()->formateur()->create();
        $course = Course::create(['user_id' => $owner->id, 'title' => 'Nouveau cours', 'slug' => 'nouveau-cours']);

        Livewire::actingAs($owner)->test(CourseEditor::class, ['course' => $course])
            ->call('newLesson')
            ->set('lessonTitle', 'Introduction')
            ->set('lessonUrl', 'https://www.youtube.com/watch?v=abcDEF12345')
            ->assertSee('Vidéo YouTube détectée')
            ->call('saveLesson')
            ->assertHasNoErrors();

        $lesson = Lesson::sole();
        $this->assertSame('youtube', $lesson->video_provider);
        $this->assertSame('abcDEF12345', $lesson->video_id);
        $this->assertSame('Introduction', $lesson->section->title);
    }

    public function test_invalid_video_link_is_rejected(): void
    {
        $owner = User::factory()->formateur()->create();
        $course = Course::create(['user_id' => $owner->id, 'title' => 'Nouveau cours', 'slug' => 'nouveau-cours']);

        Livewire::actingAs($owner)->test(CourseEditor::class, ['course' => $course])
            ->call('newLesson')
            ->set('lessonTitle', 'Intro')
            ->set('lessonUrl', 'https://example.com/film.mp4')
            ->call('saveLesson')
            ->assertHasErrors('lessonUrl');

        $this->assertSame(0, Lesson::count());
    }

    public function test_free_course_self_enrollment(): void
    {
        [$course, $lessons] = $this->courseWithLessons(User::factory()->formateur()->create());
        $student = User::factory()->create();

        Livewire::actingAs($student)->test(\App\Livewire\CourseShow::class, ['course' => $course])
            ->call('enroll')
            ->assertRedirect(route('lessons.show', [$course, $lessons[0]]));

        $this->assertTrue($student->isEnrolledIn($course));
    }

    public function test_paid_course_cannot_be_self_enrolled(): void
    {
        [$course] = $this->courseWithLessons(User::factory()->formateur()->create());
        $course->update(['price' => 25000]);

        Livewire::actingAs(User::factory()->create())->test(\App\Livewire\CourseShow::class, ['course' => $course])
            ->call('enroll')
            ->assertForbidden();
    }

    public function test_draft_course_is_hidden_from_public(): void
    {
        [$course] = $this->courseWithLessons(User::factory()->formateur()->create());
        $course->update(['status' => 'draft']);

        $this->get(route('courses.show', $course))->assertNotFound();
    }
}
