<div>
    <div class="dash-head">
        <div>
            <h1>Catégories</h1>
            <p>Les domaines de formation affichés dans le catalogue.</p>
        </div>
    </div>

    <div class="grid-2" style="align-items:start">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Catégorie</th><th>Cours</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr wire:key="cat-{{ $category->id }}">
                            <td><div class="flex"><span class="cat-dot" style="width:28px;height:28px;border-radius:8px;background:{{ $category->color }}"></span> <span class="bold">{{ $category->name }}</span></div></td>
                            <td>{{ $category->courses_count }}</td>
                            <td class="actions">
                                <button type="button" class="btn btn-icon" wire:click="edit({{ $category->id }})" aria-label="Modifier {{ $category->name }}"><x-icon name="edit" /></button>
                                <button type="button" class="btn btn-icon danger" wire:click="delete({{ $category->id }})" wire:confirm="Supprimer la catégorie « {{ $category->name }} » ?" aria-label="Supprimer {{ $category->name }}"><x-icon name="trash" /></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted center">Aucune catégorie.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form wire:submit="save" class="card stack">
            <h2 style="font-size:20px">{{ $editingId ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</h2>
            <div class="field">
                <label class="label" for="cat-name">Nom</label>
                <input id="cat-name" class="input @error('name') invalid @enderror" wire:model="name" placeholder="Ex. : Marketing digital">
                @error('name')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label class="label" for="cat-color">Couleur</label>
                <div class="flex">
                    <input id="cat-color" type="color" wire:model.live="color" style="width:52px;height:46px;border:1.5px solid #C9D3DD;border-radius:10px;padding:4px;background:#fff">
                    <input class="input" wire:model.live.debounce.300ms="color" aria-label="Code couleur" style="max-width:140px">
                </div>
                @error('color')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="flex">
                <button type="submit" class="btn btn-primary">{{ $editingId ? 'Enregistrer' : 'Ajouter' }}</button>
                @if ($editingId)<button type="button" class="btn btn-ghost" wire:click="cancel">Annuler</button>@endif
            </div>
        </form>
    </div>
</div>
