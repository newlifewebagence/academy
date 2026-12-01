<div>
    <div class="dash-head">
        <div>
            <h1>Administration</h1>
            <p>Vue d'ensemble de NewLife Academy.</p>
        </div>
        <a href="{{ route('admin.users', ['nouveau' => 1]) }}" class="btn btn-primary"><x-icon name="user-plus" class="icon-sm" /> Créer un utilisateur</a>
    </div>

    <div class="grid-4 mb-3">
        <div class="stat"><span class="feature-icon"><x-icon name="cap" /></span><div><div class="stat-value">{{ $stats['students'] }}</div><div class="stat-label">Étudiants</div></div></div>
        <div class="stat"><span class="feature-icon"><x-icon name="users" /></span><div><div class="stat-value">{{ $stats['instructors'] }}</div><div class="stat-label">Formateurs</div></div></div>
        <div class="stat"><span class="feature-icon orange"><x-icon name="book" /></span><div><div class="stat-value">{{ $stats['published'] }} <span class="small muted" style="font-weight:500">/ {{ $stats['courses'] }}</span></div><div class="stat-label">Cours publiés</div></div></div>
        <div class="stat"><span class="feature-icon orange"><x-icon name="chart" /></span><div><div class="stat-value">{{ $stats['enrollments'] }}</div><div class="stat-label">Inscriptions ({{ $stats['enrollments_30'] }} sur 30 j)</div></div></div>
    </div>

    <div class="grid-2" style="align-items:start">
        <section class="card">
            <div class="card-head">
                <h2 style="font-size:20px">Derniers comptes créés</h2>
                <a href="{{ route('admin.users') }}" class="small">Gérer les utilisateurs</a>
            </div>
            @foreach ($latestUsers as $u)
                <div class="flex" style="padding:10px 0;border-top:1px solid #E4E8EE">
                    <span class="avatar">{{ $u->initials() }}</span>
                    <span class="grow">
                        <span class="bold" style="display:block">{{ $u->name }}</span>
                        <span class="xs muted truncate" style="display:block">{{ $u->email }}</span>
                    </span>
                    <span @class(['badge', 'badge-ink' => $u->role === \App\Enums\Role::Admin, 'badge-orange' => $u->role === \App\Enums\Role::Formateur])>{{ $u->role->label() }}</span>
                </div>
            @endforeach
        </section>

        <section class="card">
            <div class="card-head">
                <h2 style="font-size:20px">Cours en brouillon</h2>
                <a href="{{ route('admin.courses') }}" class="small">Tous les cours</a>
            </div>
            @forelse ($drafts as $course)
                <a href="{{ route('formateur.courses.edit', $course) }}" class="flex" style="padding:10px 0;border-top:1px solid #E4E8EE;color:inherit">
                    <span class="grow">
                        <span class="bold truncate" style="display:block">{{ $course->title }}</span>
                        <span class="xs muted">{{ $course->instructor->name }} · {{ $course->lessons_count }} leçons</span>
                    </span>
                    <x-icon name="arrow-right" class="icon-sm" />
                </a>
            @empty
                <div class="empty"><x-icon name="check-circle" />Aucun cours en brouillon.</div>
            @endforelse
        </section>
    </div>
</div>
