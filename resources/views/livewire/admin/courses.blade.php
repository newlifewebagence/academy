<div>
    <div class="dash-head">
        <div>
            <h1>Tous les cours</h1>
            <p>Publiez, dépubliez ou supprimez les cours de tous les formateurs.</p>
        </div>
    </div>

    <div class="flex flex-wrap mb-2">
        <label class="search grow" style="min-width:240px">
            <span class="sr-only">Rechercher un cours</span>
            <x-icon name="search" />
            <input type="search" class="input" placeholder="Titre du cours…" wire:model.live.debounce.350ms="search">
        </label>
        <label>
            <span class="sr-only">Statut</span>
            <select class="select" wire:model.live="status">
                <option value="">Tous les statuts</option>
                @foreach (\App\Models\Course::STATUSES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select>
        </label>
    </div>

    @if ($courses->isEmpty())
        <div class="card empty"><x-icon name="book" />Aucun cours.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Cours</th><th>Formateur</th><th>Leçons</th><th>Inscrits</th><th>Prix</th><th>Statut</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($courses as $course)
                        <tr wire:key="ac-{{ $course->id }}">
                            <td>
                                <a href="{{ route('formateur.courses.edit', $course) }}" class="bold" style="color:#0A1F44">{{ $course->title }}</a>
                                <div class="xs muted">{{ $course->category?->name ?? 'Sans catégorie' }}</div>
                            </td>
                            <td>{{ $course->instructor->name }}</td>
                            <td>{{ $course->lessons_count }}</td>
                            <td>{{ $course->enrollments_count }}</td>
                            <td>{{ $course->priceLabel() }}</td>
                            <td><span @class(['badge', 'badge-green' => $course->isPublished(), 'badge-orange' => ! $course->isPublished()])>{{ $course->statusLabel() }}</span></td>
                            <td class="actions">
                                <button type="button" class="btn btn-sm {{ $course->isPublished() ? 'btn-ghost' : 'btn-outline' }}" wire:click="togglePublish({{ $course->id }})">{{ $course->isPublished() ? 'Dépublier' : 'Publier' }}</button>
                                <a href="{{ route('formateur.courses.edit', $course) }}" class="btn btn-icon" aria-label="Modifier {{ $course->title }}"><x-icon name="edit" /></a>
                                <button type="button" class="btn btn-icon danger" wire:click="$set('confirmingDelete', {{ $course->id }})" aria-label="Supprimer {{ $course->title }}"><x-icon name="trash" /></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $courses->links() }}
    @endif

    @if ($confirmingDelete)
        <div class="modal-backdrop" wire:click.self="$set('confirmingDelete', null)">
            <div class="modal modal-sm" role="alertdialog" aria-modal="true" aria-labelledby="del-c-title">
                <div class="modal-head"><h2 id="del-c-title">Supprimer ce cours ?</h2></div>
                <p class="muted">Sections, leçons, inscriptions et progression des étudiants seront supprimées définitivement.</p>
                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" wire:click="$set('confirmingDelete', null)">Annuler</button>
                    <button type="button" class="btn btn-danger" wire:click="delete({{ $confirmingDelete }})">Supprimer</button>
                </div>
            </div>
        </div>
    @endif
</div>
