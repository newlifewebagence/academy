<div>
    <div class="dash-head">
        <div>
            <h1>Mon profil</h1>
            <p>Vos informations personnelles et votre mot de passe.</p>
        </div>
    </div>

    <div class="grid-2" style="align-items:start">
        <form wire:submit="saveProfile" class="card stack">
            <h2 style="font-size:20px">Informations</h2>
            <div class="field">
                <label class="label" for="p-name">Nom complet</label>
                <input id="p-name" class="input @error('name') invalid @enderror" wire:model="name" autocomplete="name">
                @error('name')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label class="label" for="p-email">Adresse e-mail</label>
                <input id="p-email" type="email" class="input @error('email') invalid @enderror" wire:model="email" autocomplete="email">
                @error('email')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label class="label" for="p-phone">Téléphone</label>
                <input id="p-phone" type="tel" class="input @error('phone') invalid @enderror" wire:model="phone" autocomplete="tel" placeholder="+225 07 00 00 00 00">
                @error('phone')<span class="error">{{ $message }}</span>@enderror
            </div>
            @if (auth()->user()->hasRole('formateur', 'admin'))
                <div class="field">
                    <label class="label" for="p-bio">Présentation (affichée sur vos cours)</label>
                    <textarea id="p-bio" class="textarea @error('bio') invalid @enderror" wire:model="bio"></textarea>
                    @error('bio')<span class="error">{{ $message }}</span>@enderror
                </div>
            @endif
            <div><button class="btn btn-primary" type="submit">Enregistrer</button></div>
        </form>

        <form wire:submit="savePassword" class="card stack">
            <h2 style="font-size:20px">Mot de passe</h2>
            <div class="field">
                <label class="label" for="p-current">Mot de passe actuel</label>
                <input id="p-current" type="password" class="input @error('current_password') invalid @enderror" wire:model="current_password" autocomplete="current-password">
                @error('current_password')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label class="label" for="p-new">Nouveau mot de passe</label>
                <input id="p-new" type="password" class="input @error('password') invalid @enderror" wire:model="password" autocomplete="new-password">
                <span class="hint">8 caractères minimum.</span>
                @error('password')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label class="label" for="p-confirm">Confirmer le nouveau mot de passe</label>
                <input id="p-confirm" type="password" class="input" wire:model="password_confirmation" autocomplete="new-password">
            </div>
            <div><button class="btn btn-primary" type="submit">Changer le mot de passe</button></div>
        </form>
    </div>
</div>
