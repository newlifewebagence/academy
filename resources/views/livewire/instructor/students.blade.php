<div>
    <div class="dash-head">
        <div>
            <h1>Mes étudiants</h1>
            <p>Les étudiants inscrits à vos cours et leur progression.</p>
        </div>
    </div>

    <div class="flex flex-wrap mb-2">
        <label class="search grow" style="min-width:240px">
            <span class="sr-only">Rechercher un étudiant</span>
            <x-icon name="search" />
            <input type="search" class="input" placeholder="Nom ou e-mail…" wire:model.live.debounce.350ms="search">
        </label>
        <label>
            <span class="sr-only">Filtrer par cours</span>
            <select class="select" wire:model.live="course">
                <option value="">Tous mes cours</option>
                @foreach ($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach
            </select>
        </label>
    </div>

    @if ($enrollments->isEmpty())
        <div class="card empty"><x-icon name="users" />Aucun étudiant trouvé. Inscrivez des étudiants depuis l'onglet « Étudiants » de chaque cours.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Étudiant</th><th>Cours</th><th>Inscrit le</th><th>Progression</th></tr></thead>
                <tbody>
                    @foreach ($enrollments as $enrollment)
                        @php $pct = $enrollment->course->progressFor($enrollment->user); @endphp
                        <tr wire:key="se-{{ $enrollment->id }}">
                            <td>
                                <div class="user-cell">
                                    <span class="avatar">{{ $enrollment->user->initials() }}</span>
                                    <div><div class="bold">{{ $enrollment->user->name }}</div><div class="xs muted">{{ $enrollment->user->email }}</div></div>
                                </div>
                            </td>
                            <td><a href="{{ route('formateur.courses.edit', ['course' => $enrollment->course, 'onglet' => 'etudiants']) }}">{{ $enrollment->course->title }}</a></td>
                            <td>{{ $enrollment->enrolled_at->format('d/m/Y') }}</td>
                            <td style="min-width:160px">
                                <div class="flex"><div class="progress grow"><span style="width: {{ $pct }}%"></span></div><span class="xs bold">{{ $pct }} %</span></div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $enrollments->links() }}
    @endif
</div>
