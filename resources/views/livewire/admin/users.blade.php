<div>
    <div class="dash-head">
        <div>
            <h1>Utilisateurs</h1>
            <p>Créez les comptes étudiants, formateurs et administrateurs.</p>
        </div>
        <button type="button" class="btn btn-primary" wire:click="openCreate"><x-icon name="user-plus" class="icon-sm" /> Créer un utilisateur</button>
    </div>

    <div class="flex flex-wrap mb-2">
        <label class="search grow" style="min-width:240px">
            <span class="sr-only">Rechercher un utilisateur</span>
            <x-icon name="search" />
            <input type="search" class="input" placeholder="Nom ou e-mail…" wire:model.live.debounce.350ms="search">
        </label>
        <div class="chips" role="group" aria-label="Filtrer par rôle">
            <button type="button" @class(['chip', 'on' => $roleFilter === '']) wire:click="$set('roleFilter', '')">Tous ({{ $counts->sum() }})</button>
            @foreach (\App\Enums\Role::cases() as $r)
                <button type="button" @class(['chip', 'on' => $roleFilter === $r->value]) wire:click="$set('roleFilter', '{{ $r->value }}')">{{ $r->label() }}s ({{ $counts[$r->value] ?? 0 }})</button>
            @endforeach
        </div>
    </div>

    @if ($users->isEmpty())
        <div class="card empty"><x-icon name="users" />Aucun utilisateur trouvé.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Activité</th><th>Créé le</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr wire:key="u-{{ $u->id }}">
                            <td>
                                <div class="user-cell">
                                    <span class="avatar">{{ $u->initials() }}</span>
                                    <div>
                                        <div class="bold">{{ $u->name }} @if ($u->is(auth()->user()))<span class="xs muted">(vous)</span>@endif</div>
                                        <div class="xs muted">{{ $u->email }}{{ $u->phone ? ' · '.$u->phone : '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span @class(['badge', 'badge-ink' => $u->role === \App\Enums\Role::Admin, 'badge-orange' => $u->role === \App\Enums\Role::Formateur])>{{ $u->role->label() }}</span></td>
                            <td class="small muted">
                                @if ($u->role !== \App\Enums\Role::Etudiant){{ $u->courses_count }} cours créé{{ $u->courses_count > 1 ? 's' : '' }}<br>@endif
                                {{ $u->enrollments_count }} inscription{{ $u->enrollments_count > 1 ? 's' : '' }}
                            </td>
                            <td class="small">{{ $u->created_at->format('d/m/Y') }}</td>
                            <td class="actions">
                                <button type="button" class="btn btn-icon" wire:click="openEdit({{ $u->id }})" aria-label="Modifier {{ $u->name }}" title="Modifier"><x-icon name="edit" /></button>
                                @unless ($u->is(auth()->user()))
                                    <button type="button" class="btn btn-icon danger" wire:click="$set('confirmingDelete', {{ $u->id }})" aria-label="Supprimer {{ $u->name }}" title="Supprimer"><x-icon name="trash" /></button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    @endif

    {{-- Création / modification --}}
    @if ($showForm)
        <div class="modal-backdrop" wire:click.self="closeForm" x-data x-on:keydown.escape.window="$wire.closeForm()">
            <form class="modal" wire:submit="save" role="dialog" aria-modal="true" aria-labelledby="user-form-title">
                <div class="modal-head">
                    <h2 id="user-form-title">{{ $editingId ? 'Modifier l\'utilisateur' : 'Créer un utilisateur' }}</h2>
                    <button type="button" class="btn btn-icon" wire:click="closeForm" aria-label="Fermer"><x-icon name="x" /></button>
                </div>

                <div class="form-grid cols-2">
                    <div class="field span-2">
                        <span class="label" id="role-label">Rôle</span>
                        <div class="segmented" role="radiogroup" aria-labelledby="role-label">
                            @foreach (\App\Enums\Role::cases() as $r)
                                <label @class(['on' => $role === $r->value])>
                                    <input type="radio" wire:model.live="role" value="{{ $r->value }}"> {{ $r->label() }}
                                </label>
                            @endforeach
                        </div>
                        @error('role')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field span-2">
                        <label class="label" for="u-name">Nom complet</label>
                        <input id="u-name" class="input @error('name') invalid @enderror" wire:model="name" autocomplete="off">
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label class="label" for="u-email">Adresse e-mail</label>
                        <input id="u-email" type="email" class="input @error('email') invalid @enderror" wire:model="email" autocomplete="off">
                        @error('email')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label class="label" for="u-phone">Téléphone (facultatif)</label>
                        <input id="u-phone" type="tel" class="input @error('phone') invalid @enderror" wire:model="phone" autocomplete="off">
                        @error('phone')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field span-2">
                        <label class="label" for="u-pass">{{ $editingId ? 'Nouveau mot de passe (laisser vide pour ne pas changer)' : 'Mot de passe' }}</label>
                        <div class="flex">
                            <input id="u-pass" type="text" class="input grow @error('password') invalid @enderror" wire:model="password" autocomplete="new-password" spellcheck="false">
                            <button type="button" class="btn btn-outline btn-sm" wire:click="generatePassword">Générer</button>
                        </div>
                        <span class="hint">8 caractères minimum. Transmettez-le à l'utilisateur, il pourra le changer depuis son profil.</span>
                        @error('password')<span class="error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" wire:click="closeForm">Annuler</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">{{ $editingId ? 'Enregistrer' : 'Créer le compte' }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Récapitulatif après création --}}
    @if ($created)
        <div class="modal-backdrop">
            <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="created-title">
                <div class="modal-head">
                    <h2 id="created-title">Compte créé</h2>
                </div>
                <p class="muted">Transmettez ces identifiants à <strong>{{ $created['name'] }}</strong> ({{ $created['role'] }}). Le mot de passe ne sera plus affiché ensuite.</p>
                <div class="card card-tight" style="background:#EBF7FD;border-color:#BFE3F5" x-data="{ copied: false }">
                    <div class="small"><span class="muted">Adresse :</span> <strong>{{ route('login') }}</strong></div>
                    <div class="small"><span class="muted">E-mail :</span> <strong>{{ $created['email'] }}</strong></div>
                    <div class="small"><span class="muted">Mot de passe :</span> <strong style="font-family:monospace">{{ $created['password'] }}</strong></div>
                    <button type="button" class="btn btn-outline btn-sm mt-2"
                            x-on:click="navigator.clipboard.writeText(@js("Connexion NewLife Academy\n".route('login')."\nE-mail : ".$created['email']."\nMot de passe : ".$created['password'])).then(() => copied = true)">
                        <span x-show="!copied">Copier les identifiants</span><span x-show="copied" x-cloak>Copié</span>
                    </button>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-primary" wire:click="$set('created', null)">Terminé</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Suppression --}}
    @if ($deleting)
        <div class="modal-backdrop" wire:click.self="$set('confirmingDelete', null)">
            <div class="modal modal-sm" role="alertdialog" aria-modal="true" aria-labelledby="del-user-title">
                <div class="modal-head"><h2 id="del-user-title">Supprimer {{ $deleting->name }} ?</h2></div>
                <p class="muted">
                    Le compte sera définitivement supprimé, ainsi que ses {{ $deleting->enrollments_count }} inscription(s) et sa progression.
                    @if ($deleting->courses_count > 0)
                        <strong style="color:#B42318">Attention : ses {{ $deleting->courses_count }} cours créé(s) seront aussi supprimés.</strong>
                    @endif
                </p>
                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" wire:click="$set('confirmingDelete', null)">Annuler</button>
                    <button type="button" class="btn btn-danger" wire:click="delete({{ $deleting->id }})">Supprimer définitivement</button>
                </div>
            </div>
        </div>
    @endif
</div>
