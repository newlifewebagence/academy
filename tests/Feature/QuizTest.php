<?php

namespace Tests\Feature;

use App\Livewire\Instructor\QuizEditor;
use App\Livewire\Student\LessonPlayer;
use App\Livewire\Student\QuizTaker;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->formateur()->create();
        $this->student = User::factory()->create();
        $this->course = Course::create([
            'user_id' => $this->owner->id, 'title' => 'Cours QCM', 'slug' => 'cours-qcm',
            'status' => 'published', 'published_at' => now(),
        ]);
        $this->course->sections()->create(['title' => 'Module 1', 'position' => 1])->lessons()->create([
            'title' => 'Leçon 1', 'video_provider' => 'youtube', 'video_url' => 'https://youtu.be/abcDEF12345',
            'video_id' => 'abcDEF12345', 'position' => 1,
        ]);
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'enrolled_at' => now()]);
    }

    /** QCM de 2 questions : une à réponse unique, une à réponses multiples. */
    private function makeQuiz(int $passScore = 70): Quiz
    {
        $quiz = $this->course->sections()->first()->quiz()->create(['title' => 'QCM Module 1', 'pass_score' => $passScore]);

        $q1 = $quiz->questions()->create(['question' => 'Capitale de la Côte d\'Ivoire ?', 'position' => 1, 'explanation' => 'Yamoussoukro est la capitale politique.']);
        $q1->options()->createMany([
            ['label' => 'Abidjan', 'is_correct' => false, 'position' => 1],
            ['label' => 'Yamoussoukro', 'is_correct' => true, 'position' => 2],
        ]);

        $q2 = $quiz->questions()->create(['question' => 'Réseaux sociaux ?', 'position' => 2]);
        $q2->options()->createMany([
            ['label' => 'Facebook', 'is_correct' => true, 'position' => 1],
            ['label' => 'Excel', 'is_correct' => false, 'position' => 2],
            ['label' => 'Instagram', 'is_correct' => true, 'position' => 3],
        ]);

        return $quiz->fresh();
    }

    private function correctAnswers(Quiz $quiz): array
    {
        $out = [];
        foreach ($quiz->questions()->with('options')->get() as $q) {
            $ids = $q->options->where('is_correct', true)->pluck('id')->all();
            $out[$q->id] = $q->isMultiple() ? $ids : $ids[0];
        }

        return $out;
    }

    public function test_grading_requires_exactly_the_right_options(): void
    {
        $quiz = $this->makeQuiz();
        [$q1, $q2] = $quiz->questions()->with('options')->get()->all();
        $yamoussoukro = $q1->options->firstWhere('label', 'Yamoussoukro')->id;
        $facebook = $q2->options->firstWhere('label', 'Facebook')->id;

        // Q2 incomplète (il manque Instagram) : 1/2 = 50 % < 70 %.
        $result = $quiz->grade([$q1->id => $yamoussoukro, $q2->id => [$facebook]]);
        $this->assertSame(50, $result['score']);
        $this->assertFalse($result['passed']);

        $this->assertTrue($quiz->grade($this->correctAnswers($quiz))['passed']);
    }

    public function test_instructor_builds_a_quiz_for_a_section(): void
    {
        $section = $this->course->sections()->first();

        Livewire::actingAs($this->owner)->test(QuizEditor::class, ['course' => $this->course, 'section' => $section])
            ->call('newQuestion')
            ->set('question', 'Quel outil mesure le trafic ?')
            ->set('options', [
                ['label' => 'Google Analytics', 'correct' => true],
                ['label' => 'Photoshop', 'correct' => false],
                ['label' => '', 'correct' => false],
            ])
            ->call('saveQuestion')
            ->assertHasNoErrors();

        $quiz = $section->quiz()->sole();
        $this->assertSame(1, $quiz->questions()->count());
        $this->assertSame(2, $quiz->questions()->first()->options()->count(), 'la réponse vide est ignorée');
    }

    public function test_question_needs_a_correct_answer(): void
    {
        Livewire::actingAs($this->owner)->test(QuizEditor::class, ['course' => $this->course, 'section' => $this->course->sections()->first()])
            ->call('newQuestion')
            ->set('question', 'Question ?')
            ->set('options', [['label' => 'A', 'correct' => false], ['label' => 'B', 'correct' => false]])
            ->call('saveQuestion')
            ->assertHasErrors('options');

        $this->assertSame(0, Quiz::count());
    }

    public function test_other_instructors_cannot_edit_the_quiz(): void
    {
        $section = $this->course->sections()->first();

        $this->actingAs(User::factory()->formateur()->create())
            ->get(route('formateur.quiz.edit', [$this->course, $section]))
            ->assertForbidden();
    }

    public function test_lesson_leads_to_the_section_quiz(): void
    {
        $quiz = $this->makeQuiz();
        $lesson = $this->course->lessons()->first();

        Livewire::actingAs($this->student)->test(LessonPlayer::class, ['course' => $this->course, 'lesson' => $lesson])
            ->assertSee('Terminer et passer au QCM')
            ->call('complete')
            ->assertRedirect(route('quizzes.show', [$this->course, $quiz]));
    }

    public function test_quiz_page_does_not_reveal_answers_before_submission(): void
    {
        $quiz = $this->makeQuiz();

        $this->actingAs($this->student)->get(route('quizzes.show', [$this->course, $quiz]))
            ->assertOk()
            ->assertSee('Capitale de la Côte')
            ->assertDontSee('Bonne réponse')
            ->assertDontSee('Yamoussoukro est la capitale politique');
    }

    public function test_failing_then_passing_the_quiz_completes_the_course(): void
    {
        $quiz = $this->makeQuiz();
        $lesson = $this->course->lessons()->first();
        Livewire::actingAs($this->student)->test(LessonPlayer::class, ['course' => $this->course, 'lesson' => $lesson])->call('complete');

        $this->assertNull(Enrollment::where('user_id', $this->student->id)->value('completed_at'), 'QCM pas encore réussi');
        $this->assertSame(50, $this->course->progressFor($this->student));

        $answers = $this->correctAnswers($quiz);
        $wrong = $answers;
        $q1 = $quiz->questions()->first();
        $wrong[$q1->id] = $q1->options()->where('is_correct', false)->value('id');

        // Échec (50 %), correction affichée, puis réussite.
        Livewire::actingAs($this->student)->test(QuizTaker::class, ['course' => $this->course, 'quiz' => $quiz])
            ->set('answers', $wrong)
            ->call('submit')
            ->assertSee('Pas encore validé')
            ->assertSee('Yamoussoukro est la capitale politique')
            ->call('retry')
            ->set('answers', $answers)
            ->call('submit')
            ->assertSee('QCM réussi');

        $this->assertSame(2, QuizAttempt::count());
        $this->assertSame(100, $this->course->progressFor($this->student));
        $this->assertNotNull(Enrollment::where('user_id', $this->student->id)->value('completed_at'));
    }

    public function test_all_questions_must_be_answered(): void
    {
        $quiz = $this->makeQuiz();

        Livewire::actingAs($this->student)->test(QuizTaker::class, ['course' => $this->course, 'quiz' => $quiz])
            ->call('submit')
            ->assertHasErrors('answers');

        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_non_enrolled_student_cannot_take_the_quiz(): void
    {
        $quiz = $this->makeQuiz();

        $this->actingAs(User::factory()->create())
            ->get(route('quizzes.show', [$this->course, $quiz]))
            ->assertForbidden();
    }

    public function test_empty_quiz_is_hidden_from_students(): void
    {
        $quiz = $this->course->sections()->first()->quiz()->create(['title' => 'Vide']);

        $this->assertCount(1, $this->course->curriculum(), 'seule la leçon apparaît');
        $this->actingAs($this->student)->get(route('quizzes.show', [$this->course, $quiz]))->assertNotFound();
    }
}
