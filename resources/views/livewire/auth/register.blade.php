<div class="auth">
    <div class="auth-visual">
        <img src="{{ asset('images/certificat.jpg') }}" alt="">
        <div class="caption">
            <span class="eyebrow" style="color:#4FC8F0">NewLife Academy</span>
            <p>Rejoignez la prochaine promotion et repartez avec votre certificat.</p>
        </div>
    </div>

    <div class="auth-form">
        <div class="box">
            <x-logo />
            <h1 class="mt-4" style="font-size:30px">Créer mon compte</h1>

            @if ($course)
                <div class="card card-tight flex mb-3" style="background:#EBF7FD;border-color:#BFE3F5">
                    <x-course-thumb :course="$course" style="width:88px;border-radius:10px;flex:none" />
                    <div class="grow">
                        <span class="xs muted">Formation choisie</span>
                        <div class="bold">{{ $course->title }}</div>
                        <span class="price small">{{ $course->priceLabel() }}</span>
                    </div>
                </div>
            @else
                <p class="muted mb-3">Créez votre espace étudiant pour suivre nos formations.</p>
            @endif

            <form wire:submit="register" class="stack" novalidate>
                <div class="field">
                    <label class="label" for="r-name">Nom complet</label>
                    <input id="r-name" class="input @error('name') invalid @enderror" wire:model="name" autocomplete="name" autofocus required>
                    @error('name')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="r-email">Adresse e-mail</label>
                    <input id="r-email" type="email" class="input @error('email') invalid @enderror" wire:model="email" autocomplete="email" required>
                    @error('email')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="r-phone">Téléphone <span class="muted" style="font-weight:400">(facultatif)</span></label>
                    <input id="r-phone" type="tel" class="input @error('phone') invalid @enderror" wire:model="phone" autocomplete="tel" placeholder="+225 07 00 00 00 00">
                    @error('phone')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="form-grid cols-2">
                    <div class="field">
                        <label class="label" for="r-pass">Mot de passe</label>
                        <input id="r-pass" type="password" class="input @error('password') invalid @enderror" wire:model="password" autocomplete="new-password" required>
                        <span class="hint">8 caractères minimum.</span>
                        @error('password')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label class="label" for="r-pass2">Confirmation</label>
                        <input id="r-pass2" type="password" class="input" wire:model="password_confirmation" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="field">
                    <label class="check">
                        <input type="checkbox" wire:model="terms"> J'accepte que NewLife Academy utilise mes informations pour gérer ma formation.
                    </label>
                    @error('terms')<span class="error">{{ $message }}</span>@enderror
                </div>
                <button type="submit" class="btn btn-primary btn-block" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="register">{{ $course && $course->isFree() ? 'Créer mon compte et commencer' : 'Créer mon compte' }}</span>
                    <span wire:loading wire:target="register">Création du compte…</span>
                </button>
            </form>

            <p class="small muted mt-3">Déjà un compte ? <a href="{{ route('login') }}">Se connecter</a></p>
            <p class="small"><a href="{{ $course ? route('courses.show', $course) : route('home') }}"><x-icon name="arrow-left" class="icon-sm" style="display:inline;vertical-align:-3px" /> Retour</a></p>
        </div>
    </div>
</div>
