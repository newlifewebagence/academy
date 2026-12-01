<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Course extends Model
{
    public const LEVELS = [
        'debutant' => 'Débutant',
        'intermediaire' => 'Intermédiaire',
        'avance' => 'Avancé',
    ];

    public const STATUSES = [
        'draft' => 'Brouillon',
        'published' => 'Publié',
    ];

    protected $attributes = [
        'level' => 'debutant',
        'price' => 0,
        'status' => 'draft',
    ];

    protected $fillable = [
        'user_id', 'category_id', 'title', 'slug', 'subtitle', 'description',
        'level', 'price', 'thumbnail_path', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'cours';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Section::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Leçons dans l'ordre de lecture (section, puis position). */
    public function orderedLessons(): Collection
    {
        return $this->lessons()
            ->orderBy('sections.position')
            ->orderBy('lessons.position')
            ->orderBy('lessons.id')
            ->get();
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isFree(): bool
    {
        return $this->price === 0;
    }

    public function priceLabel(): string
    {
        return $this->isFree() ? 'Gratuit' : number_format($this->price, 0, ',', ' ').' FCFA';
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? $this->level;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path ? Storage::disk('public')->url($this->thumbnail_path) : null;
    }

    public function totalDurationLabel(): ?string
    {
        $seconds = (int) $this->lessons()->sum('duration_seconds');
        if ($seconds === 0) {
            return null;
        }
        $m = intdiv($seconds, 60);

        return $m >= 60 ? intdiv($m, 60).' h '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : $m.' min';
    }

    /** Nombre de leçons terminées par un utilisateur dans ce cours. */
    public function completedCountFor(User $user): int
    {
        return LessonProgress::where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->whereIn('lesson_id', $this->lessons()->select('lessons.id'))
            ->count();
    }

    /**
     * Parcours du cours dans l'ordre : leçons de chaque section, puis son QCM (s'il a des questions).
     *
     * @return \Illuminate\Support\Collection<int, array{type: string, model: Lesson|Quiz, section: Section, url: string, title: string}>
     */
    public function curriculum(): \Illuminate\Support\Collection
    {
        $items = collect();
        $sections = $this->sections()->with(['lessons', 'quiz' => fn ($q) => $q->withCount('questions')])->get();

        foreach ($sections as $section) {
            foreach ($section->lessons as $lesson) {
                $items->push([
                    'type' => 'lesson', 'model' => $lesson, 'section' => $section, 'title' => $lesson->title,
                    'url' => route('lessons.show', ['course' => $this->slug, 'lesson' => $lesson->id]),
                ]);
            }
            if ($section->quiz && $section->quiz->questions_count > 0) {
                $items->push([
                    'type' => 'quiz', 'model' => $section->quiz, 'section' => $section, 'title' => $section->quiz->title,
                    'url' => route('quizzes.show', ['course' => $this->slug, 'quiz' => $section->quiz->id]),
                ]);
            }
        }

        return $items;
    }

    /** QCM actifs du cours (au moins une question). */
    public function activeQuizIds(): array
    {
        return Quiz::whereIn('section_id', $this->sections()->select('id'))->has('questions')->pluck('id')->all();
    }

    /**
     * Avancement d'un utilisateur : leçons terminées + QCM réussis.
     *
     * @return array{done: int, total: int, percent: int, lessonIds: array<int>, quizIds: array<int>}
     */
    public function progressStats(User $user): array
    {
        $lessonIds = $this->lessons()->pluck('lessons.id')->all();
        $quizIds = $this->activeQuizIds();

        $doneLessons = LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')
            ->whereIn('lesson_id', $lessonIds)->pluck('lesson_id')->all();
        $passedQuizzes = QuizAttempt::where('user_id', $user->id)->where('passed', true)
            ->whereIn('quiz_id', $quizIds)->distinct()->pluck('quiz_id')->all();

        $total = count($lessonIds) + count($quizIds);
        $done = count($doneLessons) + count($passedQuizzes);

        return [
            'done' => $done,
            'total' => $total,
            'percent' => $total ? (int) round($done * 100 / $total) : 0,
            'lessonIds' => $doneLessons,
            'quizIds' => $passedQuizzes,
        ];
    }

    /** Pourcentage d'avancement (leçons + QCM). */
    public function progressFor(User $user): int
    {
        return $this->progressStats($user)['percent'];
    }

    /** Marque l'inscription comme terminée quand toutes les leçons et tous les QCM sont validés. */
    public function refreshCompletion(User $user): bool
    {
        $stats = $this->progressStats($user);
        $complete = $stats['total'] > 0 && $stats['done'] >= $stats['total'];

        $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $this->id);
        $complete
            ? $enrollment->whereNull('completed_at')->update(['completed_at' => now()])
            : $enrollment->update(['completed_at' => null]);

        return $complete;
    }
}
