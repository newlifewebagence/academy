<?php

namespace App\Livewire\Student;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.bare')]
class LessonPlayer extends Component
{
    public Course $course;

    public Lesson $lesson;

    public string $tab = 'apercu';

    public function mount(Course $course, Lesson $lesson): void
    {
        // La leçon doit appartenir au cours de l'URL.
        abort_unless($lesson->section && $lesson->section->course_id === $course->id, 404);

        $user = Auth::user();
        $canLearn = $user->can('learn', $course);
        abort_unless($canLearn || ($lesson->is_preview && $course->isPublished()), 403);

        $this->course = $course;
        $this->lesson = $lesson;

        // Mémorise la consultation (sert à « Reprendre où vous en étiez »).
        if ($user->isEnrolledIn($course)) {
            LessonProgress::firstOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id])->touch();
        }
    }

    public function complete()
    {
        $user = Auth::user();
        abort_unless($user->isEnrolledIn($this->course), 403);

        LessonProgress::updateOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $this->lesson->id],
            ['completed_at' => now()],
        );

        $lessons = $this->course->orderedLessons();
        if ($this->course->completedCountFor($user) >= $lessons->count()) {
            Enrollment::where('user_id', $user->id)->where('course_id', $this->course->id)
                ->whereNull('completed_at')->update(['completed_at' => now()]);
        }

        $next = $this->neighbour($lessons, 1);
        if ($next) {
            return $this->redirectRoute('lessons.show', ['course' => $this->course->slug, 'lesson' => $next->id]);
        }

        session()->flash('status', 'Bravo ! Vous avez terminé toutes les leçons de ce cours.');

        return $this->redirectRoute('etudiant.dashboard');
    }

    public function uncomplete(): void
    {
        LessonProgress::where('user_id', Auth::id())->where('lesson_id', $this->lesson->id)
            ->update(['completed_at' => null]);
        Enrollment::where('user_id', Auth::id())->where('course_id', $this->course->id)
            ->update(['completed_at' => null]);
    }

    private function neighbour($lessons, int $offset): ?Lesson
    {
        $index = $lessons->search(fn ($l) => $l->id === $this->lesson->id);

        return $index === false ? null : $lessons->get($index + $offset);
    }

    public function render()
    {
        $user = Auth::user();
        $lessons = $this->course->orderedLessons();
        $doneIds = LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')
            ->whereIn('lesson_id', $lessons->pluck('id'))->pluck('lesson_id')->all();
        $canLearn = $user->can('learn', $this->course);

        return view('livewire.student.lesson-player', [
            'sections' => $this->course->sections()->with('lessons')->get(),
            'doneIds' => $doneIds,
            'total' => $lessons->count(),
            'previous' => $this->neighbour($lessons, -1),
            'next' => $this->neighbour($lessons, 1),
            'enrolled' => $user->isEnrolledIn($this->course),
            'canLearn' => $canLearn,
            'isDone' => in_array($this->lesson->id, $doneIds, true),
        ])->title($this->lesson->title.' · '.$this->course->title);
    }
}
