<?php

namespace App\Livewire\Auth;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.bare')]
#[Title('Créer un compte')]
class Register extends Component
{
    /** Slug du cours choisi avant l'inscription (facultatif). */
    #[Url(as: 'cours', except: '')]
    #[Locked]
    public string $courseSlug = '';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $terms = false;

    public function register()
    {
        $key = 'register|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ]);
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ], ['terms.accepted' => 'Vous devez accepter les conditions pour créer votre compte.'], [
            'name' => 'nom', 'email' => 'adresse e-mail', 'phone' => 'téléphone', 'password' => 'mot de passe',
        ]);

        RateLimiter::hit($key, 3600);

        // Une inscription publique crée toujours un compte étudiant.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'password' => Hash::make($data['password']),
            'role' => Role::Etudiant,
        ]);

        // Envoie l'e-mail de confirmation (listener SendEmailVerificationNotification).
        event(new Registered($user));

        Auth::login($user);
        session()->regenerate();

        // Page à ouvrir une fois l'adresse e-mail confirmée.
        session()->put('url.intended', $this->destinationAfterVerification($user));

        return $this->redirectRoute('verification.notice');
    }

    private function destinationAfterVerification(User $user): string
    {
        $course = $this->course();

        if (! $course) {
            return route('etudiant.dashboard');
        }

        if ($course->isFree()) {
            Enrollment::firstOrCreate(['user_id' => $user->id, 'course_id' => $course->id], ['enrolled_at' => now()]);
            $first = $course->orderedLessons()->first();

            return $first
                ? route('lessons.show', ['course' => $course->slug, 'lesson' => $first->id])
                : route('etudiant.dashboard');
        }

        return route('courses.show', $course);
    }

    private function course(): ?Course
    {
        return $this->courseSlug !== ''
            ? Course::published()->where('slug', $this->courseSlug)->first()
            : null;
    }

    public function render()
    {
        return view('livewire.auth.register', ['course' => $this->course()]);
    }
}
