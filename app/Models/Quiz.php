<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    protected $fillable = ['section_id', 'title', 'pass_score'];

    protected $attributes = ['pass_score' => 70];

    protected function casts(): array
    {
        return ['pass_score' => 'integer'];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position')->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function passedBy(User $user): bool
    {
        return $this->attempts()->where('user_id', $user->id)->where('passed', true)->exists();
    }

    /**
     * Corrige les réponses : une question est juste si les options cochées
     * sont exactement les bonnes réponses.
     *
     * @param  array<int|string, array<int>|int|string|null>  $answers  [question_id => option_id(s)]
     * @return array{score: int, correct: int, total: int, passed: bool, answers: array<int, array<int>>, results: array<int, bool>}
     */
    public function grade(array $answers): array
    {
        $questions = $this->questions()->with('options')->get();
        $normalized = [];
        $results = [];

        foreach ($questions as $question) {
            $validIds = $question->options->pluck('id')->all();
            $given = collect((array) ($answers[$question->id] ?? []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => in_array($id, $validIds, true))
                ->unique()->sort()->values()->all();
            $expected = $question->options->where('is_correct', true)->pluck('id')->sort()->values()->all();

            $normalized[$question->id] = $given;
            $results[$question->id] = $given !== [] && $given === $expected;
        }

        $total = $questions->count();
        $correct = count(array_filter($results));
        $score = $total ? (int) round($correct * 100 / $total) : 0;

        return [
            'score' => $score,
            'correct' => $correct,
            'total' => $total,
            'passed' => $total > 0 && $score >= $this->pass_score,
            'answers' => $normalized,
            'results' => $results,
        ];
    }
}
