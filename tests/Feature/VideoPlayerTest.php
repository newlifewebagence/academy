<?php

namespace Tests\Feature;

use App\Livewire\Student\LessonPlayer;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VideoPlayerTest extends TestCase
{
    use RefreshDatabase;

    private function setUpLesson(): array
    {
        $course = Course::create([
            'user_id' => User::factory()->formateur()->create()->id,
            'title' => 'Cours vidéo', 'slug' => 'cours-video', 'status' => 'published', 'published_at' => now(),
        ]);
        $section = $course->sections()->create(['title' => 'S1', 'position' => 1]);
        $lessons = collect([1, 2])->map(fn ($i) => $section->lessons()->create([
            'title' => "Leçon $i", 'video_provider' => 'youtube', 'video_url' => 'https://youtu.be/abcDEF1234'.$i,
            'video_id' => 'abcDEF1234'.$i, 'position' => $i,
        ]));
        $student = User::factory()->create();
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'enrolled_at' => now()]);

        return [$course, $lessons, $student];
    }

    public function test_lesson_page_uses_the_newlife_player_without_a_visible_youtube_iframe(): void
    {
        [$course, $lessons, $student] = $this->setUpLesson();

        $this->actingAs($student)->get(route('lessons.show', [$course, $lessons[0]]))
            ->assertOk()
            ->assertSee('js/player.js', false)
            ->assertSee('nlPlayer(', false)
            ->assertSee('Lecture automatique')
            ->assertDontSee('<iframe', false)
            ->assertDontSee('YouTube');
    }

    public function test_autoplay_preference_is_off_by_default_and_saved_per_student(): void
    {
        [$course, $lessons, $student] = $this->setUpLesson();

        $this->actingAs($student)->get(route('lessons.show', [$course, $lessons[0]]))
            ->assertSee($this->jsonKey('autoplay').':false', false);

        Livewire::actingAs($student)->test(LessonPlayer::class, ['course' => $course, 'lesson' => $lessons[0]])
            ->call('setAutoplay', true);

        $this->assertTrue($student->fresh()->autoplay_videos);

        $this->actingAs($student->fresh())->get(route('lessons.show', [$course, $lessons[1]]))
            ->assertSee($this->jsonKey('autoplay').':true', false);
    }

    /** Clé telle que @js() l'écrit dans le HTML (guillemets encodés en "). */
    private function jsonKey(string $key): string
    {
        $quote = chr(92).'u0022';

        return $quote.$key.$quote;
    }

    public function test_player_script_is_only_loaded_on_lesson_pages(): void
    {
        $this->get('/')->assertDontSee('js/player.js', false);
    }
}
