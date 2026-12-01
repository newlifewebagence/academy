<div>
    <div class="dash-head">
        <div>
            <h1>Mes cours</h1>
            <p>Créez vos formations, ajoutez vos vidéos et publiez-les.</p>
        </div>
        <button type="button" class="btn btn-primary" wire:click="$set('showCreate', true)"><x-icon name="plus" class="icon-sm" /> Nouveau cours</button>
    </div>

    @if ($courses->isEmpty())
        <div class="card empty">
            <x-icon name="video" />
            Vous n'avez pas encore de cours. Commencez par en créer un.
        </div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Cours</th><th>Catégorie</th><th>Leçons</th><th>Inscrits</th><th>Prix</th><th>Statut</th><th><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($courses as $course)
                        <tr wire:key="c-{{ $course->id }}">
                            <td>
                                <a href="{{ route('formateur.courses.edit', $course) }}" class="bold" style="color:#0A1F44">{{ $course->title }}</a>
                                <div class="xs muted">{{ $course->levelLabel() }}</div>
                            </td>
                            <td>{{ $course->category?->name ?? '—' }}</td>
                            <td>{{ $course->lessons_count }}</td>
                            <td>{{ $course->enrollments_count }}</td>
                            <td>{{ $course->priceLabel() }}</td>
                            <td><span @class(['badge', 'badge-green' => $course->isPublished(), 'badge-orange' => ! $course->isPublished()])>{{ $course->statusLabel() }}</span></td>
                            <td class="actions">
                                <a href="{{ route('formateur.courses.edit', $course) }}" class="btn btn-icon" aria-label="Modifier {{ $course->title }}" title="Modifier"><x-icon name="edit" /></a>
                                <a href="{{ route('courses.show', $course) }}" class="btn btn-icon" aria-label="Voir la fiche de {{ $course->title }}" title="Voir la fiche"><x-icon name="eye" /></a>
                                <button type="button" class="btn btn-icon danger" wire:click="$set('confirmingDelete', {{ $course->id }})" aria-label="Supprimer {{ $course->title }}" title="Supprimer"><x-icon name="trash" /></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $courses->links() }}
    @endif

    @if ($showCreate)
        <div class="modal-backdrop" wire:click.self="$set('showCreate', false)" x-data x-on:keydown.escape.window="$wire.set('showCreate', false)">
            <form class="modal" wire:submit="create" role="dialog" aria-modal="true" aria-labelledby="new-course-title">
                <div class="modal-head">
                    <h2 id="new-course-title">Nouveau cours</h2>
                    <button type="button" class="btn btn-icon" wire:click="$set('showCreate', false)" aria-label="Fermer"><x-icon name="x" /></button>
                </div>
                <div class="form-grid cols-2">
                    <div class="field span-2">
                        <label class="label" for="nc-title">Titre du cours</label>
                        <input id="nc-title" class="input @error('title') invalid @enderror" wire:model="title" placeholder="Ex. : Les bases du marketing digital" autofocus>
                        @error('title')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label class="label" for="nc-cat">Catégorie</label>
                        <select id="nc-cat" class="select" wire:model="category_id">
                            <option value="">— Aucune —</option>
                            @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                        </select>
                        @error('category_id')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label class="label" for="nc-level">Niveau</label>
                        <select id="nc-level" class="select" wire:model="level">
                            @foreach (\App\Models\Course::LEVELS as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field span-2">
                        <label class="label" for="nc-price">Prix (FCFA)</label>
                        <input id="nc-price" type="number" min="0" step="500" class="input @error('price') invalid @enderror" wire:model="price">
                        <span class="hint">0 = cours gratuit.</span>
                        @error('price')<span class="error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" wire:click="$set('showCreate', false)">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer et ajouter des leçons</button>
                </div>
            </form>
        </div>
    @endif

    @if ($confirmingDelete)
        <div class="modal-backdrop" wire:click.self="$set('confirmingDelete', null)">
            <div class="modal modal-sm" role="alertdialog" aria-modal="true" aria-labelledby="del-title">
                <div class="modal-head"><h2 id="del-title">Supprimer ce cours ?</h2></div>
                <p class="muted">Toutes les sections, leçons et inscriptions de ce cours seront supprimées. Cette action est définitive.</p>
                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" wire:click="$set('confirmingDelete', null)">Annuler</button>
                    <button type="button" class="btn btn-danger" wire:click="delete({{ $confirmingDelete }})">Supprimer</button>
                </div>
            </div>
        </div>
    @endif
</div>
