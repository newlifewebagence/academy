<?php

namespace App\Livewire\Student;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Support\Collection;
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

        $finished = $this->course->refreshCompletion($user);
        $next = $this->neighbour($this->course->curriculum(), 1);

        if ($next) {
            return $this->redirect($next['url']);
        }

        session()->flash('status', $finished
            ? 'Bravo ! Vous avez terminé ce cours.'
            : 'Dernière leçon terminée. Il vous reste des étapes à valider dans le programme.');

        return $this->redirectRoute('etudiant.dashboard');
    }

    /** Préférence « Lecture automatique » de l'étudiant (lancement + enchaînement des leçons). */
    public function setAutoplay(bool $on): void
    {
        Auth::user()->update(['autoplay_videos' => $on]);
        $this->skipRender();
    }

    public function uncomplete(): void
    {
        LessonProgress::where('user_id', Auth::id())->where('lesson_id', $this->lesson->id)
            ->update(['completed_at' => null]);
        $this->course->refreshCompletion(Auth::user());
    }

    private function neighbour(Collection $items, int $offset): ?array
    {
        $index = $items->search(fn ($i) => $i['type'] === 'lesson' && $i['model']->id === $this->lesson->id);

        return $index === false ? null : $items->get($index + $offset);
    }

    public function render()
    {
        $user = Auth::user();
        $items = $this->course->curriculum();
        $stats = $this->course->progressStats($user);

        return view('livewire.student.lesson-player', [
            'items' => $items,
            'stats' => $stats,
            'previous' => $this->neighbour($items, -1),
            'next' => $this->neighbour($items, 1),
            'enrolled' => $user->isEnrolledIn($this->course),
            'autoplay' => (bool) $user->autoplay_videos,
            'canLearn' => $user->can('learn', $this->course),
            'isDone' => in_array($this->lesson->id, $stats['lessonIds'], true),
        ])->title($this->lesson->title.' · '.$this->course->title);
    }
}
