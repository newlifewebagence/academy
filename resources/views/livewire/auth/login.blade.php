<div class="auth">
    <div class="auth-visual">
        <img src="{{ asset('images/promotion-5.jpg') }}" alt="">
        <div class="caption">
            <span class="eyebrow" style="color:#4FC8F0">NewLife Academy</span>
            <p>Votre prochaine compétence commence ici.</p>
        </div>
    </div>

    <div class="auth-form">
        <div class="box">
            <x-logo />
            <h1 class="mt-4" style="font-size:30px">Connexion</h1>
            <p class="muted mb-3">Accédez à votre espace étudiant, formateur ou administrateur.</p>

            <form wire:submit="login" class="stack" novalidate>
                <div class="field">
                    <label class="label" for="email">Adresse e-mail</label>
                    <input id="email" type="email" class="input @error('email') invalid @enderror" wire:model="email" autocomplete="username" autofocus required>
                    @error('email')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="password">Mot de passe</label>
                    <input id="password" type="password" class="input @error('password') invalid @enderror" wire:model="password" autocomplete="current-password" required>
                    @error('password')<span class="error">{{ $message }}</span>@enderror
                </div>
                <label class="check">
                    <input type="checkbox" wire:model="remember"> Rester connecté
                </label>
                <button type="submit" class="btn btn-primary btn-block" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">Se connecter</span>
                    <span wire:loading wire:target="login">Connexion…</span>
                </button>
            </form>

            <p class="small muted mt-3">Pas encore de compte ? <a href="{{ route('register') }}">Créer mon compte</a></p>
            <p class="small"><a href="{{ route('home') }}"><x-icon name="arrow-left" class="icon-sm" style="display:inline;vertical-align:-3px" /> Retour au site</a></p>
        </div>
    </div>
</div>
