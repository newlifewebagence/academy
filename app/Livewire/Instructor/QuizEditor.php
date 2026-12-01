<?php

namespace App\Livewire\Instructor;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class QuizEditor extends Component
{
    public Course $course;

    public Section $section;

    // --- Paramètres du QCM
    public string $title = '';

    public $pass_score = 70;

    // --- Question en cours d'édition
    public bool $showForm = false;

    public ?int $questionId = null;

    public string $question = '';

    public string $explanation = '';

    /** @var array<int, array{label: string, correct: bool}> */
    public array $options = [];

    public function mount(Course $course, Section $section): void
    {
        $this->authorize('update', $course);
        abort_unless($section->course_id === $course->id, 404);

        $this->course = $course;
        $this->section = $section;

        $quiz = $section->quiz;
        $this->title = $quiz?->title ?? 'QCM : '.$section->title;
        $this->pass_score = $quiz?->pass_score ?? 70;
    }

    private function quiz(): ?Quiz
    {
        return $this->section->quiz()->first();
    }

    private function quizOrCreate(): Quiz
    {
        return $this->quiz() ?? $this->section->quiz()->create([
            'title' => $this->title ?: 'QCM : '.$this->section->title,
            'pass_score' => (int) $this->pass_score ?: 70,
        ]);
    }

    public function saveSettings(): void
    {
        $this->authorize('update', $this->course);
        $data = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'pass_score' => ['required', 'integer', 'min:1', 'max:100'],
        ], [], ['title' => 'titre', 'pass_score' => 'score de réussite']);

        $this->quizOrCreate()->update($data);
        $this->dispatch('notify', message: 'Paramètres du QCM enregistrés.');
    }

    // ============================================================ Questions

    private function findQuestion(int $id): QuizQuestion
    {
        $quiz = $this->quiz();
        abort_unless($quiz, 404);

        return $quiz->questions()->findOrFail($id);
    }

    public function newQuestion(): void
    {
        $this->resetForm();
        $this->options = [
            ['label' => '', 'correct' => true],
            ['label' => '', 'correct' => false],
            ['label' => '', 'correct' => false],
        ];
        $this->showForm = true;
    }

    public function editQuestion(int $id): void
    {
        $question = $this->findQuestion($id);
        $this->resetForm();
        $this->questionId = $question->id;
        $this->question = $question->question;
        $this->explanation = (string) $question->explanation;
        $this->options = $question->options->map(fn ($o) => ['label' => $o->label, 'correct' => $o->is_correct])->all();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('showForm', 'questionId', 'question', 'explanation', 'options');
        $this->resetValidation();
    }

    public function addOption(): void
    {
        if (count($this->options) < 6) {
            $this->options[] = ['label' => '', 'correct' => false];
        }
    }

    public function removeOption(int $index): void
    {
        if (count($this->options) > 2) {
            unset($this->options[$index]);
            $this->options = array_values($this->options);
        }
    }

    public function saveQuestion(): void
    {
        $this->authorize('update', $this->course);

        // On ignore les réponses laissées vides.
        $this->options = array_values(array_filter($this->options, fn ($o) => trim($o['label'] ?? '') !== ''));
        while (count($this->options) < 2) {
            $this->options[] = ['label' => '', 'correct' => false];
        }

        $this->validate([
            'question' => ['required', 'string', 'max:1000'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'options' => ['array', 'min:2', 'max:6'],
            'options.*.label' => ['required', 'string', 'max:500'],
            'options.*.correct' => ['boolean'],
        ], [
            'options.min' => 'Ajoutez au moins 2 réponses.',
            'options.max' => '6 réponses maximum.',
        ], ['question' => 'question', 'explanation' => 'explication', 'options.*.label' => 'réponse']);

        if (! collect($this->options)->contains(fn ($o) => ! empty($o['correct']))) {
            $this->addError('options', 'Cochez au moins une bonne réponse.');

            return;
        }

        DB::transaction(function () {
            $quiz = $this->quizOrCreate();

            $question = $this->questionId
                ? tap($this->findQuestion($this->questionId))->update(['question' => $this->question, 'explanation' => $this->explanation ?: null])
                : $quiz->questions()->create([
                    'question' => $this->question,
                    'explanation' => $this->explanation ?: null,
                    'position' => (int) $quiz->questions()->max('position') + 1,
                ]);

            // Les réponses sont réécrites à chaque enregistrement.
            $question->options()->delete();
            foreach ($this->options as $i => $option) {
                $question->options()->create([
                    'label' => trim($option['label']),
                    'is_correct' => (bool) ($option['correct'] ?? false),
                    'position' => $i + 1,
                ]);
            }
        });

        $message = $this->questionId ? 'Question mise à jour.' : 'Question ajoutée.';
        $this->resetForm();
        $this->dispatch('notify', message: $message);
    }

    public function deleteQuestion(int $id): void
    {
        $this->authorize('update', $this->course);
        $this->findQuestion($id)->delete();
        $this->dispatch('notify', message: 'Question supprimée.');
    }

    public function moveQuestion(int $id, int $direction): void
    {
        $this->authorize('update', $this->course);
        $questions = $this->quiz()?->questions()->get()->values();
        if (! $questions) {
            return;
        }

        $index = $questions->search(fn ($q) => $q->id === $id);
        $target = $index === false ? null : $index + ($direction < 0 ? -1 : 1);
        if ($target === null || $target < 0 || $target >= $questions->count()) {
            return;
        }

        $ordered = $questions->all();
        [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];
        foreach ($ordered as $position => $q) {
            $q->update(['position' => $position + 1]);
        }
    }

    public function deleteQuiz()
    {
        $this->authorize('update', $this->course);
        $this->quiz()?->delete();
        session()->flash('status', 'QCM supprimé.');

        return $this->redirectRoute('formateur.courses.edit', $this->course);
    }

    public function render()
    {
        $quiz = $this->quiz();

        return view('livewire.instructor.quiz-editor', [
            'quiz' => $quiz,
            'questions' => $quiz ? $quiz->questions()->with('options')->get() : collect(),
            'attemptsCount' => $quiz ? $quiz->attempts()->count() : 0,
            'passRate' => $quiz && $quiz->attempts()->exists()
                ? (int) round($quiz->attempts()->where('passed', true)->distinct('user_id')->count('user_id') * 100
                    / max(1, $quiz->attempts()->distinct('user_id')->count('user_id')))
                : null,
        ])->title('QCM · '.$this->section->title);
    }
}
