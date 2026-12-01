<div>
    <div class="dash-head">
        <div>
            <h1>Bonjour {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}</h1>
            <p>Vue d'ensemble de vos formations.</p>
        </div>
        <a href="{{ route('formateur.courses', ['nouveau' => 1]) }}" class="btn btn-primary"><x-icon name="plus" class="icon-sm" /> Nouveau cours</a>
    </div>

    <div class="grid-4 mb-3">
        <div class="stat"><span class="feature-icon"><x-icon name="book" /></span><div><div class="stat-value">{{ $stats['courses'] }}</div><div class="stat-label">Cours créés</div></div></div>
        <div class="stat"><span class="feature-icon"><x-icon name="eye" /></span><div><div class="stat-value">{{ $stats['published'] }}</div><div class="stat-label">Publiés</div></div></div>
        <div class="stat"><span class="feature-icon orange"><x-icon name="video" /></span><div><div class="stat-value">{{ $stats['lessons'] }}</div><div class="stat-label">Leçons vidéo</div></div></div>
        <div class="stat"><span class="feature-icon orange"><x-icon name="users" /></span><div><div class="stat-value">{{ $stats['students'] }}</div><div class="stat-label">Étudiants</div></div></div>
    </div>

    <div class="grid-2" style="align-items:start">
        <section class="card">
            <div class="card-head">
                <h2 style="font-size:20px">Mes cours</h2>
                <a href="{{ route('formateur.courses') }}" class="small">Tout voir</a>
            </div>
            @forelse ($courses as $course)
                <a href="{{ route('formateur.courses.edit', $course) }}" class="flex" style="padding:10px 0;border-top:1px solid #E4E8EE;color:inherit">
                    <x-course-thumb :course="$course" style="width:72px;border-radius:10px;flex:none" />
                    <span class="grow">
                        <span class="bold truncate" style="display:block">{{ $course->title }}</span>
                        <span class="xs muted">{{ $course->lessons_count }} leçons · {{ $course->enrollments_count }} inscrits</span>
                    </span>
                    <span @class(['badge', 'badge-green' => $course->isPublished(), 'badge-orange' => ! $course->isPublished()])>{{ $course->statusLabel() }}</span>
                </a>
            @empty
                <div class="empty"><x-icon name="video" />Vous n'avez pas encore créé de cours.</div>
            @endforelse
        </section>

        <section class="card">
            <div class="card-head">
                <h2 style="font-size:20px">Inscriptions récentes</h2>
                <a href="{{ route('formateur.students') }}" class="small">Mes étudiants</a>
            </div>
            @forelse ($recent as $enrollment)
                <div class="flex" style="padding:10px 0;border-top:1px solid #E4E8EE">
                    <span class="avatar">{{ $enrollment->user->initials() }}</span>
                    <span class="grow">
                        <span class="bold" style="display:block">{{ $enrollment->user->name }}</span>
                        <span class="xs muted truncate" style="display:block">{{ $enrollment->course->title }}</span>
                    </span>
                    <span class="xs muted">{{ $enrollment->enrolled_at->diffForHumans() }}</span>
                </div>
            @empty
                <div class="empty"><x-icon name="users" />Aucune inscription pour le moment.</div>
            @endforelse
        </section>
    </div>
</div>
