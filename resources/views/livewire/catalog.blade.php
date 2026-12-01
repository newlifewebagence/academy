<div>
    <section class="page-head">
        <div class="container">
            <span class="eyebrow">Catalogue</span>
            <h1>Toutes nos formations</h1>
            <p class="muted mb-3">Trouvez le cours qui correspond à votre objectif et à votre niveau.</p>

            <div class="filters">
                <label class="search">
                    <span class="sr-only">Rechercher un cours</span>
                    <x-icon name="search" />
                    <input type="search" class="input" placeholder="Rechercher un cours…" wire:model.live.debounce.350ms="search">
                </label>
                <label>
                    <span class="sr-only">Niveau</span>
                    <select class="select" wire:model.live="level">
                        <option value="">Tous les niveaux</option>
                        @foreach (\App\Models\Course::LEVELS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="sr-only">Prix</span>
                    <select class="select" wire:model.live="price">
                        <option value="">Tous les prix</option>
                        <option value="gratuit">Gratuits</option>
                        <option value="payant">Payants</option>
                    </select>
                </label>
                <label>
                    <span class="sr-only">Trier par</span>
                    <select class="select" wire:model.live="sort">
                        <option value="recents">Plus récents</option>
                        <option value="populaires">Plus suivis</option>
                        <option value="prix-croissant">Prix croissant</option>
                        <option value="prix-decroissant">Prix décroissant</option>
                    </select>
                </label>
            </div>

            @if ($categories->isNotEmpty())
                <div class="chips mt-2" role="group" aria-label="Catégories">
                    <button type="button" @class(['chip', 'on' => $category === '']) wire:click="setCategory('')">Toutes</button>
                    @foreach ($categories as $cat)
                        <button type="button" @class(['chip', 'on' => $category === $cat->slug]) wire:click="setCategory('{{ $cat->slug }}')">{{ $cat->name }}</button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section" style="padding-top:40px">
        <div class="container">
            <p class="small muted mb-2" wire:loading.remove>{{ $courses->total() }} {{ $courses->total() > 1 ? 'formations trouvées' : 'formation trouvée' }}</p>
            <p class="small muted mb-2" wire:loading>Recherche…</p>

            @if ($courses->isEmpty())
                <div class="card empty">
                    <x-icon name="search" />
                    Aucun cours ne correspond à ces critères.
                </div>
            @else
                <div class="grid-4">
                    @foreach ($courses as $course)
                        <x-course-card :course="$course" wire:key="course-{{ $course->id }}" />
                    @endforeach
                </div>
                {{ $courses->links() }}
            @endif
        </div>
    </section>
</div>
