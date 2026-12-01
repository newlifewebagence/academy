<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // E-mail de confirmation de compte, en français.
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new MailMessage)
                ->subject('Confirmez votre adresse e-mail · NewLife Academy')
                ->greeting('Bonjour '.$notifiable->name.',')
                ->line('Bienvenue sur NewLife Academy ! Votre compte étudiant a bien été créé.')
                ->line('Pour l\'activer et accéder à vos formations, confirmez votre adresse e-mail en cliquant sur le bouton ci-dessous.')
                ->action('Confirmer mon adresse e-mail', $url)
                ->line('Ce lien est valable '.config('auth.verification.expire', 60).' minutes.')
                ->line('Si vous n\'avez pas créé de compte sur NewLife Academy, vous pouvez ignorer ce message.')
                ->salutation("À très vite,\nL'équipe NewLife Academy");
        });
    }
}
