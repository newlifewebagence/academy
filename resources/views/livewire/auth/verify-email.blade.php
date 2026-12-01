<div class="auth">
    <div class="auth-visual">
        <img src="{{ asset('images/certificat.jpg') }}" alt="">
        <div class="caption">
            <span class="eyebrow" style="color:#4FC8F0">NewLife Academy</span>
            <p>Plus qu'une étape avant votre première leçon.</p>
        </div>
    </div>

    <div class="auth-form">
        <div class="box">
            <x-logo />
            <span class="feature-icon mt-4" style="width:56px;height:56px"><x-icon name="mail" /></span>
            <h1 class="mt-2" style="font-size:28px">Confirmez votre adresse e-mail</h1>
            <p class="muted">
                Nous avons envoyé un lien de confirmation à <strong style="color:#0A1F44">{{ $user->email }}</strong>.
                Cliquez sur ce lien pour activer votre compte et accéder à vos formations.
            </p>
            <p class="small muted">Pensez à regarder dans vos courriers indésirables (spam) si vous ne le trouvez pas.</p>

            @if ($sent)
                <div class="flash mb-2" role="status"><x-icon name="check-circle" /> Un nouveau lien vient de vous être envoyé.</div>
            @endif
            @error('resend')<div class="flash error-flash mb-2" role="alert"><x-icon name="x" /> {{ $message }}</div>@enderror

            <button type="button" class="btn btn-primary btn-block" wire:click="resend" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="resend">Renvoyer l'e-mail de confirmation</span>
                <span wire:loading wire:target="resend">Envoi…</span>
            </button>

            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-ghost btn-block">Se déconnecter</button>
            </form>

            <p class="small muted mt-3">Mauvaise adresse ? Déconnectez-vous et créez un nouveau compte avec la bonne adresse e-mail.</p>
        </div>
    </div>
</div>
