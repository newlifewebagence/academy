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
                $course->done_count = $course->completedCountFor($user);
                $course->progress = $course->lessons_count ? (int) round($course->done_count * 100 / $course->lessons_count) : 0;

                return $course;
            });

        $inProgress = $courses->filter(fn ($c) => $c->progress < 100 || $c->lessons_count === 0)->values();
        $completed = $courses->filter(fn ($c) => $c->lessons_count > 0 && $c->progress === 100)->values();

        // Dernière leçon touchée : reprise du parcours.
        $last = LessonProgress::where('user_id', $user->id)
            ->whereHas('lesson.section.course', fn ($q) => $q->published()->whereIn('id', $courses->pluck('id')))
            ->with('lesson.section.course')
            ->latest('updated_at')
            ->first();

        $resume = null;
        if ($last) {
            $course = $courses->firstWhere('id', $last->lesson->section->course_id);
            $lessons = $course->orderedLessons();
            $next = $lessons->first(fn ($l) => ! LessonProgress::where('user_id', $user->id)
                ->where('lesson_id', $l->id)->whereNotNull('completed_at')->exists()) ?? $last->lesson;
            $resume = ['course' => $course, 'lesson' => $next];
        } elseif ($inProgress->isNotEmpty()) {
            $course = $inProgress->first();
            $first = $course->orderedLessons()->first();
            $resume = $first ? ['course' => $course, 'lesson' => $first] : null;
        }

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
