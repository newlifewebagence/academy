<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.bare')]
#[Title('Confirmez votre adresse e-mail')]
class VerifyEmail extends Component
{
    public bool $sent = false;

    public function mount()
    {
        if (Auth::user()->hasVerifiedEmail()) {
            return $this->redirectIntended(route('dashboard'));
        }
    }

    public function resend()
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return $this->redirectIntended(route('dashboard'));
        }

        $key = 'verify-resend|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('resend', 'Trop de demandes. Réessayez dans '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).');

            return null;
        }
        RateLimiter::hit($key, 600);

        $user->sendEmailVerificationNotification();
        $this->sent = true;

        return null;
    }

    public function render()
    {
        return view('livewire.auth.verify-email', ['user' => Auth::user()]);
    }
}
