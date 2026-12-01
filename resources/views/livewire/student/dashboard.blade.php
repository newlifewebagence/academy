<div>
    <div class="dash-head">
        <div>
            <h1>Bonjour {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}</h1>
            <p>Voici où vous en êtes dans vos formations.</p>
        </div>
        <a href="{{ route('courses.index') }}" class="btn btn-outline"><x-icon name="search" class="icon-sm" /> Trouver un cours</a>
    </div>

    @if ($resume)
        <section class="resume mb-3">
            <x-course-thumb :course="$resume['course']" />
            <div>
                <span class="eyebrow" style="color:#4FC8F0;margin:0">Reprendre où vous en étiez</span>
                <h2>{{ $resume['course']->title }}</h2>
                <p class="small mb-1">Leçon : {{ $resume['lesson']->title }}</p>
                <div class="flex">
                    <div class="progress dark grow"><span style="width: {{ $resume['course']->progress }}%"></span></div>
                    <span class="small">{{ $resume['course']->progress }} %</span>
                </div>
            </div>
            <a href="{{ route('lessons.show', [$resume['course'], $resume['lesson']]) }}" class="btn btn-orange">
                <x-icon name="play" class="icon-sm" /> Continuer
            </a>
        </section>
    @endif

    <div class="grid-4 mb-3">
        <div class="stat"><span class="feature-icon"><x-icon name="book" /></span><div><div class="stat-value">{{ $stats['enrolled'] }}</div><div class="stat-label">Cours suivis</div></div></div>
        <div class="stat"><span class="feature-icon"><x-icon name="clock" /></span><div><div class="stat-value">{{ $stats['in_progress'] }}</div><div class="stat-label">En cours</div></div></div>
        <div class="stat"><span class="feature-icon orange"><x-icon name="award" /></span><div><div class="stat-value">{{ $stats['completed'] }}</div><div class="stat-label">Terminés</div></div></div>
        <div class="stat"><span class="feature-icon orange"><x-icon name="check-circle" /></span><div><div class="stat-value">{{ $stats['lessons_done'] }}</div><div class="stat-label">Leçons terminées</div></div></div>
    </div>

    <div class="card">
        <div class="tabs" role="tablist">
            <button type="button" role="tab" @class(['tab', 'on' => $tab === 'en-cours']) aria-selected="{{ $tab === 'en-cours' ? 'true' : 'false' }}" wire:click="$set('tab', 'en-cours')">En cours</button>
            <button type="button" role="tab" @class(['tab', 'on' => $tab === 'termines']) aria-selected="{{ $tab === 'termines' ? 'true' : 'false' }}" wire:click="$set('tab', 'termines')">Terminés</button>
            <button type="button" role="tab" @class(['tab', 'on' => $tab === 'tous']) aria-selected="{{ $tab === 'tous' ? 'true' : 'false' }}" wire:click="$set('tab', 'tous')">Tous</button>
        </div>

        @if ($courses->isEmpty())
            <div class="empty">
                <x-icon name="book" />
                @if ($stats['enrolled'] === 0)
                    Vous n'êtes inscrit à aucun cours pour le moment.
                    <div class="mt-2"><a href="{{ route('courses.index') }}" class="btn btn-primary">Parcourir le catalogue</a></div>
                @else
                    Aucun cours dans cet onglet.
                @endif
            </div>
        @else
            <div class="grid-3">
                @foreach ($courses as $course)
                    @php $first = $course->orderedLessons()->first(); @endphp
                    <article class="course-card" wire:key="enr-{{ $course->id }}">
                        <x-course-thumb :course="$course">
                            @if ($course->progress === 100 && $course->lessons_count > 0)
                                <span class="badge badge-green">Terminé</span>
                            @endif
                        </x-course-thumb>
                        <div class="course-body">
                            <h3>{{ $course->title }}</h3>
                            <span class="xs muted">{{ $course->instructor->name }}</span>
                            <div class="flex mt-1">
                                <div class="progress grow"><span style="width: {{ $course->progress }}%"></span></div>
                                <span class="xs bold">{{ $course->progress }} %</span>
                            </div>
                            <span class="xs muted">{{ $course->done_count }} / {{ $course->lessons_count }} leçons</span>
                            <div class="course-foot">
                                <a href="{{ route('courses.show', $course) }}" class="small">Programme</a>
                                @if ($first)
                                    <a href="{{ route('lessons.show', [$course, $first]) }}" class="btn btn-primary btn-sm">{{ $course->progress > 0 ? 'Continuer' : 'Commencer' }}</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

    @if ($recommended->isNotEmpty())
        <section class="mt-4">
            <h2 style="font-size:22px">Recommandé pour vous</h2>
            <div class="grid-3">
                @foreach ($recommended as $course)
                    <x-course-card :course="$course" />
                @endforeach
            </div>
        </section>
    @endif
</div>
