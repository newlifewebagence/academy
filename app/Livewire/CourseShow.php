<?php

namespace App\Livewire;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public')]
class CourseShow extends Component
{
    public Course $course;

    public function mount(Course $course): void
    {
        // Un brouillon n'est visible que par son auteur et l'admin.
        abort_unless($course->isPublished() || Auth::user()?->can('update', $course), 404);

        $this->course = $course;
    }

    /** Inscription directe aux cours gratuits. */
    public function enroll()
    {
        if (! Auth::check()) {
            // Après connexion, on revient sur cette fiche cours pour finaliser l'inscription.
            session()->put('url.intended', route('courses.show', $this->course));

            return $this->redirectRoute('login');
        }

        abort_unless($this->course->isPublished() && $this->course->isFree(), 403);

        Enrollment::firstOrCreate(
            ['user_id' => Auth::id(), 'course_id' => $this->course->id],
            ['enrolled_at' => now()],
        );

        return $this->startLearning();
    }

    public function startLearning()
    {
        $first = $this->course->orderedLessons()->first();

        if (! $first) {
            $this->dispatch('notify', message: 'Ce cours ne contient pas encore de leçon.');

            return null;
        }

        return $this->redirectRoute('lessons.show', ['course' => $this->course->slug, 'lesson' => $first->id]);
    }

    public function render()
    {
        $user = Auth::user();
        $this->course->load(['category', 'instructor', 'sections.lessons', 'sections.quiz' => fn ($q) => $q->withCount('questions')]);

        return view('livewire.course-show', [
            'enrolled' => $user?->isEnrolledIn($this->course) ?? false,
            'canManage' => $user?->can('update', $this->course) ?? false,
            'lessonCount' => $this->course->sections->sum(fn ($s) => $s->lessons->count()),
            'duration' => $this->course->totalDurationLabel(),
            'studentCount' => $this->course->enrollments()->count(),
        ])->title($this->course->title);
    }
}
