<div>
    <section class="course-hero">
        <div class="container">
            <div style="max-width:720px">
                <a href="{{ route('courses.index') }}" class="small" style="color:#9FC3EA"><x-icon name="arrow-left" class="icon-sm" style="display:inline;vertical-align:-3px" /> Catalogue</a>
                <div class="flex flex-wrap mt-2 mb-2">
                    @if ($course->category)
                        <span class="badge" style="background:{{ $course->category->color }};color:#fff">{{ $course->category->name }}</span>
                    @endif
                    <span class="badge badge-ink" style="background:#1F4377">{{ $course->levelLabel() }}</span>
                    @unless ($course->isPublished())
                        <span class="badge badge-orange">Brouillon — visible par vous seul</span>
                    @endunless
                </div>
                <h1>{{ $course->title }}</h1>
                @if ($course->subtitle)
                    <p style="font-size:18px">{{ $course->subtitle }}</p>
                @endif
                <div class="course-meta" style="color:#B8C8DF;font-size:14px">
                    <span><x-icon name="user" class="icon-sm" /> {{ $course->instructor->name }}</span>
                    <span><x-icon name="play" class="icon-sm" /> {{ $lessonCount }} leçon{{ $lessonCount > 1 ? 's' : '' }}</span>
                    @if ($duration)<span><x-icon name="clock" class="icon-sm" /> {{ $duration }}</span>@endif
                    <span><x-icon name="users" class="icon-sm" /> {{ $studentCount }} inscrit{{ $studentCount > 1 ? 's' : '' }}</span>
                </div>
            </div>
        </div>
    </section>

    <div class="container course-layout">
        <div class="stack">
            @if ($course->description)
                <section>
                    <h2>À propos de ce cours</h2>
                    <div class="muted" style="white-space:pre-line">{{ $course->description }}</div>
                </section>
            @endif

            <section>
                <h2>Programme</h2>
                @if ($course->sections->isEmpty())
                    <div class="card empty">Le programme est en cours de préparation.</div>
                @else
                    <div class="curriculum">
                        @foreach ($course->sections as $section)
                            <div class="curriculum-section">
                                <div class="curriculum-title">
                                    <span>{{ $section->title }}</span>
                                    <span class="small muted">{{ $section->lessons->count() }} leçon{{ $section->lessons->count() > 1 ? 's' : '' }}</span>
                                </div>
                                <ol>
                                    @foreach ($section->lessons as $lesson)
                                        <li>
                                            <x-icon name="{{ $lesson->is_preview || $enrolled || $canManage ? 'play' : 'lock' }}" class="icon-sm" style="color:#1597CF" />
                                            <span class="grow">
                                                @if (($lesson->is_preview && auth()->check()) || $enrolled || $canManage)
                                                    <a href="{{ route('lessons.show', [$course, $lesson]) }}">{{ $lesson->title }}</a>
                                                @else
                                                    {{ $lesson->title }}
                                                @endif
                                            </span>
                                            @if ($lesson->is_preview)<span class="badge badge-green">Aperçu gratuit</span>@endif
                                            @if ($lesson->durationLabel())<span class="xs muted">{{ $lesson->durationLabel() }}</span>@endif
                                        </li>
                                    @endforeach
                                    @if ($section->quiz && $section->quiz->questions_count > 0)
                                        <li>
                                            <x-icon name="check-circle" class="icon-sm" style="color:#F39200" />
                                            <span class="grow">
                                                @if ($enrolled || $canManage)
                                                    <a href="{{ route('quizzes.show', [$course, $section->quiz]) }}">{{ $section->quiz->title }}</a>
                                                @else
                                                    {{ $section->quiz->title }}
                                                @endif
                                            </span>
                                            <span class="badge badge-orange">QCM</span>
                                            <span class="xs muted">{{ $section->quiz->questions_count }} question{{ $section->quiz->questions_count > 1 ? 's' : '' }}</span>
                                        </li>
                                    @endif
                                </ol>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card flex" style="align-items:flex-start">
                <span class="avatar avatar-lg">{{ $course->instructor->initials() }}</span>
                <div>
                    <span class="eyebrow mb-0">Votre formateur</span>
                    <h3 class="mb-1">{{ $course->instructor->name }}</h3>
                    @if ($course->instructor->bio)
                        <p class="muted small mb-0" style="white-space:pre-line">{{ $course->instructor->bio }}</p>
                    @endif
                </div>
            </section>
        </div>

        <aside class="course-aside">
            <div class="buy-card">
                <x-course-thumb :course="$course" />
                <div class="inner">
                    <div class="price" style="font-size:28px">{{ $course->priceLabel() }}</div>

                    @if ($enrolled || $canManage)
                        <button type="button" class="btn btn-primary btn-block mt-2" wire:click="startLearning">
                            <x-icon name="play" class="icon-sm" /> {{ $enrolled ? 'Continuer le cours' : 'Voir le cours' }}
                        </button>
                    @elseif (! auth()->check() && $course->isPublished())
                        <a href="{{ route('register', ['cours' => $course->slug]) }}" class="btn btn-primary btn-block mt-2">
                            <x-icon name="user-plus" class="icon-sm" /> {{ $course->isFree() ? "S'inscrire gratuitement" : "S'inscrire à cette formation" }}
                        </a>
                        <button type="button" class="btn btn-ghost btn-block mt-1" wire:click="enroll">J'ai déjà un compte</button>
                    @elseif ($course->isFree())
                        <button type="button" class="btn btn-primary btn-block mt-2" wire:click="enroll" wire:loading.attr="disabled">
                            S'inscrire gratuitement
                        </button>
                    @else
                        <div class="flash mt-2" style="background:#EBF7FD;color:#0A1F44;border-color:#BFE3F5">
                            <x-icon name="mail" />
                            <span class="small">Pour vous inscrire à cette formation, contactez l'équipe NewLife Academy : votre accès sera activé par votre formateur.</span>
                        </div>
                    @endif

                    <ul class="ticks mt-3" style="flex-direction:column;gap:10px">
                        <li><x-icon name="video" class="icon-sm" /> {{ $lessonCount }} leçon{{ $lessonCount > 1 ? 's' : '' }} vidéo</li>
                        <li><x-icon name="infinity" class="icon-sm" /> Accès illimité</li>
                        <li><x-icon name="phone" class="icon-sm" /> Sur mobile et ordinateur</li>
                        <li><x-icon name="award" class="icon-sm" /> Certificat de formation</li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>
</div>
