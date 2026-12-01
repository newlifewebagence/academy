<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    protected $fillable = ['quiz_id', 'question', 'explanation', 'position'];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class)->orderBy('position')->orderBy('id');
    }

    /** Plusieurs bonnes réponses : cases à cocher ; sinon boutons radio. */
    public function isMultiple(): bool
    {
        return $this->options->where('is_correct', true)->count() > 1;
    }
}
