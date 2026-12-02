<?php

namespace App\Models;

use App\Support\Duration;
use App\Support\VideoEmbed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lesson extends Model
{
    protected $fillable = [
        'section_id', 'title', 'description', 'video_provider', 'video_url',
        'video_id', 'video_hash', 'duration_seconds', 'is_preview', 'position',
    ];

    protected function casts(): array
    {
        return [
            'is_preview' => 'boolean',
            'duration_seconds' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function embedUrl(): string
    {
        return VideoEmbed::embedUrl($this->video_provider, $this->video_id, $this->video_hash);
    }

    public function providerLabel(): string
    {
        return $this->video_provider === 'vimeo' ? 'Vimeo' : 'YouTube';
    }

    public function durationLabel(): ?string
    {
        return Duration::format($this->duration_seconds);
    }
}
