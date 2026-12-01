<?php

namespace App\Livewire\Student;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.bare')]
class QuizTaker extends Component
{
    public Course $course;

    public Quiz $quiz;

    /** Réponses en cours : [question_id => option_id | [option_id, ...]] */
    public array $answers = [];

    /** Tentative affichée (correction) ; null = formulaire. */
    #[Locked]
    public ?int $attemptId = null;

    public function mount(Course $course, Quiz $quiz): void
    {
        abort_unless($quiz->section && $quiz->section->course_id === $course->id, 404);
        abort_unless(Auth::user()->can('learn', $course), 403);
        abort_unless($quiz->questions()->exists(), 404);

        $this->course = $course;
        $this->quiz = $quiz;

        // On réaffiche la dernière correction si l'étudiant a déjà passé ce QCM.
        $this->attemptId = QuizAttempt::where('user_id', Auth::id())->where('quiz_id', $quiz->id)
            ->latest('id')->value('id');

        $this->initAnswers();
    }

    /** Questions à choix multiples : tableau vide (cases à cocher) ; sinon null (bouton radio). */
    private function initAnswers(): void
    {
        $this->answers = $this->quiz->questions()->with('options')->get()
            ->mapWithKeys(fn ($q) => [$q->id => $q->isMultiple() ? [] : null])
            ->all();
    }

    public function submit(): void
    {
        $questions = $this->quiz->questions()->pluck('id');
        $missing = $questions->filter(fn ($id) => empty($this->answers[$id]));

        if ($missing->isNotEmpty()) {
            $this->addError('answers', 'Répondez à toutes les questions avant de valider ('.$missing->count().' sans réponse).');

            return;
        }

        $result = $this->quiz->grade($this->answers);
        $user = Auth::user();

        $attempt = QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $this->quiz->id,
            'score' => $result['score'],
            'correct_count' => $result['correct'],
            'question_count' => $result['total'],
            'passed' => $result['passed'],
            'answers' => $result['answers'],
        ]);

        if ($user->isEnrolledIn($this->course)) {
            $this->course->refreshCompletion($user);
        }

        $this->attemptId = $attempt->id;
        $this->initAnswers();
    }

    public function retry(): void
    {
        $this->attemptId = null;
        $this->initAnswers();
        $this->resetErrorBag();
    }

    private function neighbour(Collection $items, int $offset): ?array
    {
        $index = $items->search(fn ($i) => $i['type'] === 'quiz' && $i['model']->id === $this->quiz->id);

        return $index === false ? null : $items->get($index + $offset);
    }

    public function render()
    {
        $user = Auth::user();
        $items = $this->course->curriculum();
        $attempt = $this->attemptId
            ? QuizAttempt::where('user_id', $user->id)->where('quiz_id', $this->quiz->id)->find($this->attemptId)
            : null;

        return view('livewire.student.quiz-taker', [
            'questions' => $this->quiz->questions()->with('options')->get(),
            'attempt' => $attempt,
            'results' => $attempt ? $this->quiz->grade($attempt->answers)['results'] : [],
            'bestScore' => QuizAttempt::where('user_id', $user->id)->where('quiz_id', $this->quiz->id)->max('score'),
            'items' => $items,
            'stats' => $this->course->progressStats($user),
            'previous' => $this->neighbour($items, -1),
            'next' => $this->neighbour($items, 1),
            'enrolled' => $user->isEnrolledIn($this->course),
        ])->title($this->quiz->title.' · '.$this->course->title);
    }
}
