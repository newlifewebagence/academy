<?php

namespace App\Livewire\Student;

use App\Models\Course;
use App\Models\LessonProgress;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Mon espace étudiant')]
class Dashboard extends Component
{
    #[Url(as: 'onglet', except: 'en-cours')]
    public string $tab = 'en-cours';

    public function render()
    {
        $user = Auth::user();

        $courses = Course::whereIn('id', $user->enrollments()->select('course_id'))
            ->published()
            ->with(['category', 'instructor'])
            ->withCount('lessons')
            ->get()
            ->map(function (Course $course) use ($user) {
                $stats = $course->progressStats($user);
                $course->done_count = $stats['done'];
                $course->total_count = $stats['total'];
                $course->progress = $stats['percent'];

                // Prochaine étape à faire (leçon non terminée ou QCM non réussi).
                $items = $course->curriculum();
                $course->next_item = $items->first(fn ($i) => ! in_array(
                    $i['model']->id,
                    $i['type'] === 'quiz' ? $stats['quizIds'] : $stats['lessonIds'],
                    true,
                )) ?? $items->first();

                return $course;
            });

        $inProgress = $courses->filter(fn ($c) => $c->progress < 100 || $c->total_count === 0)->values();
        $completed = $courses->filter(fn ($c) => $c->total_count > 0 && $c->progress === 100)->values();

        // Reprise : cours de la dernière leçon consultée, sinon premier cours en cours.
        $last = LessonProgress::where('user_id', $user->id)
            ->whereHas('lesson.section.course', fn ($q) => $q->published()->whereIn('id', $courses->pluck('id')))
            ->with('lesson.section')
            ->latest('updated_at')
            ->first();

        $resumeCourse = $last
            ? $courses->firstWhere('id', $last->lesson->section->course_id)
            : $inProgress->first();
        $resume = $resumeCourse && $resumeCourse->next_item
            ? ['course' => $resumeCourse, 'item' => $resumeCourse->next_item]
            : null;

        $list = match ($this->tab) {
            'termines' => $completed,
            'tous' => $courses,
            default => $inProgress,
        };

        return view('livewire.student.dashboard', [
            'user' => $user,
            'courses' => $list,
            'resume' => $resume,
            'stats' => [
                'enrolled' => $courses->count(),
                'in_progress' => $inProgress->count(),
                'completed' => $completed->count(),
                'lessons_done' => LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')->count(),
            ],
            'recommended' => Course::published()
                ->whereNotIn('id', $courses->pluck('id'))
                ->with(['category', 'instructor'])->withCount('lessons')
                ->latest('published_at')->take(3)->get(),
        ]);
    }
}
