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

    /** Pourcentage de leçons terminées par un utilisateur. */
    public function progressFor(User $user): int
    {
        $total = $this->lessons()->count();

        return $total === 0 ? 0 : (int) round($this->completedCountFor($user) * 100 / $total);
    }
}
