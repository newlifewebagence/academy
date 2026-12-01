<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Auth\Register;
use App\Models\Course;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function course(int $price = 0): Course
    {
        $course = Course::create([
            'user_id' => User::factory()->formateur()->create()->id,
            'title' => 'Marketing', 'slug' => 'marketing', 'price' => $price,
            'status' => 'published', 'published_at' => now(),
        ]);
        $course->sections()->create(['title' => 'S1', 'position' => 1])->lessons()->create([
            'title' => 'Intro', 'video_provider' => 'youtube', 'video_url' => 'https://youtu.be/abcDEF12345', 'video_id' => 'abcDEF12345',
        ]);

        return $course;
    }

    private function fill($component)
    {
        return $component->set('name', 'Koffi Yao')->set('email', 'koffi@example.com')
            ->set('password', 'MotDePasse1')->set('password_confirmation', 'MotDePasse1')->set('terms', true);
    }

    public function test_course_page_shows_signup_button_to_guests(): void
    {
        $course = $this->course();

        $this->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee(route('register', ['cours' => 'marketing']), false);

        $this->get('/inscription?cours=marketing')->assertOk()->assertSee('Marketing');
    }

    public function test_signup_sends_confirmation_email_then_opens_first_lesson_once_verified(): void
    {
        Notification::fake();
        $course = $this->course();
        $lesson = $course->orderedLessons()->first();

        $this->fill(Livewire::withQueryParams(['cours' => 'marketing'])->test(Register::class))
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'koffi@example.com')->sole();
        $this->assertSame(Role::Etudiant, $user->role);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertTrue($user->isEnrolledIn($course));
        $this->assertAuthenticatedAs($user);

        // L'e-mail de confirmation part, en français.
        $verificationUrl = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $n) use ($user, &$verificationUrl) {
            $mail = $n->toMail($user);
            $verificationUrl = $mail->actionUrl;

            return str_contains($mail->subject, 'Confirmez votre adresse e-mail');
        });

        // Tant que le compte n'est pas confirmé, les cours sont bloqués.
        $this->get(route('lessons.show', [$course, $lesson]))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('koffi@example.com');

        // Le lien de l'e-mail confirme le compte et ouvre la première leçon.
        $this->get($verificationUrl)->assertRedirect(route('lessons.show', [$course, $lesson]));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('lessons.show', [$course, $lesson]))->assertOk();
    }

    public function test_signup_on_paid_course_creates_account_without_enrollment(): void
    {
        Notification::fake();
        $course = $this->course(25000);

        $this->fill(Livewire::withQueryParams(['cours' => 'marketing'])->test(Register::class))
            ->call('register')
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'koffi@example.com')->sole();
        $this->assertFalse($user->isEnrolledIn($course));
        $this->assertSame(route('courses.show', $course), session('url.intended'));
    }

    public function test_invalid_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $badUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('autre@example.com')]);

        $this->actingAs($user)->get($badUrl)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_confirmation_email_can_be_resent(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        Livewire::actingAs($user)->test(\App\Livewire\Auth\VerifyEmail::class)
            ->call('resend')
            ->assertSet('sent', true);

        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_unverified_users_cannot_reach_their_space(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/mon-espace')->assertRedirect(route('verification.notice'));
    }

    public function test_signup_validation(): void
    {
        User::factory()->create(['email' => 'koffi@example.com']);

        $this->fill(Livewire::test(Register::class))
            ->set('password_confirmation', 'autre')
            ->set('terms', false)
            ->call('register')
            ->assertHasErrors(['email', 'password', 'terms']);
    }

    public function test_logged_in_users_cannot_open_signup(): void
    {
        $this->actingAs(User::factory()->create())->get('/inscription')->assertRedirect(route('dashboard'));
    }
}
