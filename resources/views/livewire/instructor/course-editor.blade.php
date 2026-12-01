<div>
    <a href="{{ route('formateur.courses') }}" class="small"><x-icon name="arrow-left" class="icon-sm" style="display:inline;vertical-align:-3px" /> Mes cours</a>

    <div class="dash-head mt-1">
        <div>
            <div class="flex flex-wrap mb-1">
                <span @class(['badge', 'badge-green' => $course->isPublished(), 'badge-orange' => ! $course->isPublished()])>{{ $course->statusLabel() }}</span>
                <span class="xs muted">{{ $lessonCount }} leçon{{ $lessonCount > 1 ? 's' : '' }} · {{ $enrollments->count() }} inscrit{{ $enrollments->count() > 1 ? 's' : '' }}</span>
            </div>
            <h1>{{ $course->title }}</h1>
        </div>
        <div class="flex flex-wrap">
            <a href="{{ route('courses.show', $course) }}" class="btn btn-outline" target="_blank" rel="noopener"><x-icon name="eye" class="icon-sm" /> Aperçu</a>
            <button type="button" wire:click="togglePublish" @class(['btn', 'btn-primary' => ! $course->isPublished(), 'btn-ghost' => $course->isPublished()])>
                {{ $course->isPublished() ? 'Repasser en brouillon' : 'Publier le cours' }}
            </button>
        </div>
    </div>
    @error('publish')<div class="flash error-flash mb-3"><x-icon name="x" /> {{ $message }}</div>@enderror

    <div class="tabs" role="tablist">
        <button type="button" role="tab" @class(['tab', 'on' => $tab === 'programme']) wire:click="$set('tab', 'programme')">Programme & vidéos</button>
        <button type="button" role="tab" @class(['tab', 'on' => $tab === 'infos']) wire:click="$set('tab', 'infos')">Informations</button>
        <button type="button" role="tab" @class(['tab', 'on' => $tab === 'etudiants']) wire:click="$set('tab', 'etudiants')">Étudiants ({{ $enrollments->count() }})</button>
    </div>

    {{-- ================================================= PROGRAMME --}}
    @if ($tab === 'programme')
        <div class="flex between flex-wrap mb-2">
            <p class="muted mb-0">Organisez votre cours en sections, puis ajoutez vos leçons vidéo (YouTube ou Vimeo).</p>
            <button type="button" class="btn btn-primary" wire:click="newLesson"><x-icon name="plus" class="icon-sm" /> Ajouter une leçon vidéo</button>
        </div>

        @forelse ($sections as $section)
            <div class="section-block" wire:key="s-{{ $section->id }}">
                <div class="section-block-head">
                    @if ($editingSectionId === $section->id)
                        <form wire:submit="updateSection" class="flex grow flex-wrap">
                            <label class="sr-only" for="es-{{ $section->id }}">Titre de la section</label>
                            <input id="es-{{ $section->id }}" class="input grow" wire:model="editingSectionTitle" autofocus>
                            <button class="btn btn-primary btn-sm" type="submit">Enregistrer</button>
                            <button class="btn btn-ghost btn-sm" type="button" wire:click="$set('editingSectionId', null)">Annuler</button>
                        </form>
                    @else
                        <x-icon name="layers" style="color:#1597CF" />
                        <strong class="grow">{{ $section->title }}</strong>
                        <span class="xs muted">{{ $section->lessons->count() }} leçon{{ $section->lessons->count() > 1 ? 's' : '' }}</span>
                        <button type="button" class="btn btn-icon" wire:click="moveSection({{ $section->id }}, -1)" aria-label="Monter la section" @disabled($loop->first)><x-icon name="arrow-up" /></button>
                        <button type="button" class="btn btn-icon" wire:click="moveSection({{ $section->id }}, 1)" aria-label="Descendre la section" @disabled($loop->last)><x-icon name="arrow-down" /></button>
                        <button type="button" class="btn btn-icon" wire:click="editSection({{ $section->id }})" aria-label="Renommer la section"><x-icon name="edit" /></button>
                        <button type="button" class="btn btn-icon danger" wire:click="deleteSection({{ $section->id }})" wire:confirm="Supprimer la section « {{ $section->title }} » et ses {{ $section->lessons->count() }} leçon(s) ?" aria-label="Supprimer la section"><x-icon name="trash" /></button>
                    @endif
                </div>
                @foreach ($section->lessons as $lesson)
                    <div class="lesson-row" wire:key="l-{{ $lesson->id }}">
                        <span class="num">{{ $loop->iteration }}</span>
                        <div class="grow">
                            <div class="bold">{{ $lesson->title }}</div>
                            <div class="xs muted flex" style="gap:8px">
                                <span class="badge {{ $lesson->video_provider === 'vimeo' ? 'badge-ink' : 'badge-red' }}">{{ $lesson->providerLabel() }}</span>
                                @if ($lesson->durationLabel())<span>{{ $lesson->durationLabel() }}</span>@endif
                                @if ($lesson->is_preview)<span class="badge badge-green">Aperçu gratuit</span>@endif
                            </div>
                        </div>
                        <button type="button" class="btn btn-icon" wire:click="moveLesson({{ $lesson->id }}, -1)" aria-label="Monter la leçon" @disabled($loop->first)><x-icon name="arrow-up" /></button>
                        <button type="button" class="btn btn-icon" wire:click="moveLesson({{ $lesson->id }}, 1)" aria-label="Descendre la leçon" @disabled($loop->last)><x-icon name="arrow-down" /></button>
                        <a href="{{ route('lessons.show', [$course, $lesson]) }}" class="btn btn-icon" aria-label="Regarder la leçon" target="_blank" rel="noopener"><x-icon name="play" /></a>
                        <button type="button" class="btn btn-icon" wire:click="editLesson({{ $lesson->id }})" aria-label="Modifier la leçon"><x-icon name="edit" /></button>
                        <button type="button" class="btn btn-icon danger" wire:click="deleteLesson({{ $lesson->id }})" wire:confirm="Supprimer la leçon « {{ $lesson->title }} » ?" aria-label="Supprimer la leçon"><x-icon name="trash" /></button>
                    </div>
                @endforeach
                @if ($section->quiz)
                    <div class="lesson-row" wire:key="qz-{{ $section->quiz->id }}">
                        <span class="num" style="background:#FEF1DC;color:#9A5400"><x-icon name="check-circle" class="icon-sm" /></span>
                        <div class="grow">
                            <div class="bold">{{ $section->quiz->title }}</div>
                            <div class="xs muted flex" style="gap:8px">
                                <span class="badge badge-orange">QCM</span>
                                <span>{{ $section->quiz->questions_count }} question{{ $section->quiz->questions_count > 1 ? 's' : '' }} · réussite à {{ $section->quiz->pass_score }} %</span>
                                @if ($section->quiz->questions_count === 0)<span class="badge badge-gray">Invisible tant qu'il est vide</span>@endif
                            </div>
                        </div>
                        <a href="{{ route('formateur.quiz.edit', [$course, $section]) }}" class="btn btn-outline btn-sm"><x-icon name="edit" class="icon-sm" /> Gérer le QCM</a>
                    </div>
                @endif
                <div class="lesson-row">
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="newLesson({{ $section->id }})"><x-icon name="plus" class="icon-sm" /> Leçon dans cette section</button>
                    @unless ($section->quiz)
                        <a href="{{ route('formateur.quiz.edit', [$course, $section]) }}" class="btn btn-ghost btn-sm"><x-icon name="check-circle" class="icon-sm" /> Ajouter un QCM</a>
                    @endunless
                </div>
            </div>
        @empty
            <div class="card empty">
                <x-icon name="video" />
                Votre cours est vide. Ajoutez une première section ou directement une leçon vidéo.
            </div>
        @endforelse

        <form wire:submit="addSection" class="card card-tight flex flex-wrap mt-2">
            <label class="sr-only" for="new-section">Titre de la nouvelle section</label>
            <input id="new-section" class="input grow @error('newSection') invalid @enderror" wire:model="newSection" placeholder="Nouvelle section, ex. : Module 2 — Les réseaux sociaux" style="min-width:220px">
            <button type="submit" class="btn btn-outline"><x-icon name="plus" class="icon-sm" /> Ajouter la section</button>
            @error('newSection')<span class="error" style="width:100%">{{ $message }}</span>@enderror
        </form>
    @endif

    {{-- ================================================= INFORMATIONS --}}
    @if ($tab === 'infos')
        <form wire:submit="saveCourse" class="card">
            <div class="form-grid cols-2">
                <div class="field span-2">
                    <label class="label" for="c-title">Titre</label>
                    <input id="c-title" class="input @error('title') invalid @enderror" wire:model="title">
                    @error('title')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field span-2">
                    <label class="label" for="c-subtitle">Sous-titre</label>
                    <input id="c-subtitle" class="input @error('subtitle') invalid @enderror" wire:model="subtitle" placeholder="Une phrase qui donne envie de suivre le cours">
                    @error('subtitle')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field span-2">
                    <label class="label" for="c-desc">Description</label>
                    <textarea id="c-desc" class="textarea @error('description') invalid @enderror" wire:model="description" rows="6" placeholder="Objectifs, public visé, prérequis…"></textarea>
                    @error('description')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="c-cat">Catégorie</label>
                    <select id="c-cat" class="select" wire:model="category_id">
                        <option value="">— Aucune —</option>
                        @foreach ($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                    </select>
                    @error('category_id')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="c-level">Niveau</label>
                    <select id="c-level" class="select" wire:model="level">
                        @foreach (\App\Models\Course::LEVELS as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="c-price">Prix (FCFA)</label>
                    <input id="c-price" type="number" min="0" step="500" class="input @error('price') invalid @enderror" wire:model="price">
                    <span class="hint">0 = gratuit : les étudiants connectés peuvent s'inscrire seuls.</span>
                    @error('price')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="c-thumb">Image de couverture</label>
                    <input id="c-thumb" type="file" class="input" wire:model="thumbnail" accept="image/jpeg,image/png,image/webp" style="padding-top:9px">
                    <span class="hint">JPG, PNG ou WebP, 2 Mo max. Format 16:9 conseillé.</span>
                    <span class="hint" wire:loading wire:target="thumbnail">Envoi en cours…</span>
                    @error('thumbnail')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="span-2" style="max-width:320px">
                    @if ($thumbnail && ! $errors->has('thumbnail'))
                        <div class="thumb" style="border-radius:12px"><img src="{{ $thumbnail->temporaryUrl() }}" alt="Aperçu de la nouvelle couverture"></div>
                    @else
                        <x-course-thumb :course="$course" style="border-radius:12px" />
                    @endif
                </div>
            </div>
            <div class="modal-foot" style="justify-content:flex-start">
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Enregistrer les informations</button>
            </div>
        </form>
    @endif

    {{-- ================================================= ÉTUDIANTS --}}
    @if ($tab === 'etudiants')
        <form wire:submit="enrollStudent" class="card mb-3">
            <h2 style="font-size:18px">Inscrire un étudiant</h2>
            <p class="small muted">L'étudiant doit déjà avoir un compte (créé par l'administrateur).</p>
            <div class="flex flex-wrap" style="align-items:flex-start">
                <div class="field grow" style="min-width:240px">
                    <label class="sr-only" for="st-email">Adresse e-mail de l'étudiant</label>
                    <input id="st-email" type="email" list="students-list" class="input @error('studentEmail') invalid @enderror" wire:model="studentEmail" placeholder="adresse@exemple.com" autocomplete="off">
                    <datalist id="students-list">
                        @foreach ($studentSuggestions as $s)<option value="{{ $s->email }}">{{ $s->name }}</option>@endforeach
                    </datalist>
                    @error('studentEmail')<span class="error">{{ $message }}</span>@enderror
                </div>
                <button type="submit" class="btn btn-primary"><x-icon name="user-plus" class="icon-sm" /> Inscrire</button>
            </div>
        </form>

        @if ($enrollments->isEmpty())
            <div class="card empty"><x-icon name="users" />Aucun étudiant inscrit à ce cours.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Étudiant</th><th>Inscrit le</th><th>Progression</th><th><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($enrollments as $enrollment)
                            <tr wire:key="e-{{ $enrollment->id }}">
                                <td>
                                    <div class="user-cell">
                                        <span class="avatar">{{ $enrollment->user->initials() }}</span>
                                        <div><div class="bold">{{ $enrollment->user->name }}</div><div class="xs muted">{{ $enrollment->user->email }}</div></div>
                                    </div>
                                </td>
                                <td>{{ $enrollment->enrolled_at->format('d/m/Y') }}</td>
                                <td style="min-width:160px">
                                    <div class="flex"><div class="progress grow"><span style="width: {{ $progress[$enrollment->id] }}%"></span></div><span class="xs bold">{{ $progress[$enrollment->id] }} %</span></div>
                                </td>
                                <td class="actions">
                                    <button type="button" class="btn btn-icon danger" wire:click="unenroll({{ $enrollment->id }})" wire:confirm="Retirer {{ $enrollment->user->name }} de ce cours ?" aria-label="Retirer {{ $enrollment->user->name }}"><x-icon name="trash" /></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

    {{-- ================================================= MODALE LEÇON --}}
    @if ($showLessonForm)
        <div class="modal-backdrop" wire:click.self="closeLessonForm" x-data x-on:keydown.escape.window="$wire.closeLessonForm()">
            <form class="modal" wire:submit="saveLesson" role="dialog" aria-modal="true" aria-labelledby="lesson-title" style="max-width:640px">
                <div class="modal-head">
                    <h2 id="lesson-title">{{ $lessonId ? 'Modifier la leçon' : 'Ajouter une leçon vidéo' }}</h2>
                    <button type="button" class="btn btn-icon" wire:click="closeLessonForm" aria-label="Fermer"><x-icon name="x" /></button>
                </div>

                <div class="form-grid cols-2">
                    <div class="field">
                        <label class="label" for="l-section">Section</label>
                        <select id="l-section" class="select @error('lessonSectionId') invalid @enderror" wire:model="lessonSectionId">
                            @foreach ($sections as $s)<option value="{{ $s->id }}">{{ $s->title }}</option>@endforeach
                        </select>
                        @error('lessonSectionId')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label class="label" for="l-minutes">Durée (minutes)</label>
                        <input id="l-minutes" type="number" min="0" class="input @error('lessonMinutes') invalid @enderror" wire:model="lessonMinutes" placeholder="Ex. : 12">
                        @error('lessonMinutes')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field span-2">
                        <label class="label" for="l-title">Titre de la leçon</label>
                        <input id="l-title" class="input @error('lessonTitle') invalid @enderror" wire:model="lessonTitle" placeholder="Ex. : Définir sa cible">
                        @error('lessonTitle')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field span-2">
                        <label class="label" for="l-url">Lien de la vidéo (YouTube ou Vimeo)</label>
                        <input id="l-url" type="url" class="input @error('lessonUrl') invalid @enderror" wire:model.live.debounce.400ms="lessonUrl" placeholder="https://youtu.be/… ou https://vimeo.com/…">
                        @if ($this->detectedVideo)
                            @if ($this->detectedVideo['provider'])
                                <div class="detect"><x-icon name="check-circle" class="icon-sm" /> Vidéo {{ $this->detectedVideo['provider'] === 'vimeo' ? 'Vimeo' : 'YouTube' }} détectée · ID : {{ $this->detectedVideo['id'] }}{{ $this->detectedVideo['hash'] ? ' (lien privé)' : '' }}</div>
                            @else
                                <div class="detect bad"><x-icon name="x" class="icon-sm" /> Lien YouTube ou Vimeo non reconnu.</div>
                            @endif
                        @endif
                        @error('lessonUrl')<span class="error">{{ $message }}</span>@enderror
                        <span class="hint">Conseil : sur YouTube, mettez la vidéo en « Non répertoriée ». Sur Vimeo, choisissez « Masquer de Vimeo » et limitez l'intégration au domaine du site.</span>
                    </div>
                    <div class="field span-2">
                        <label class="label" for="l-desc">Description (facultatif)</label>
                        <textarea id="l-desc" class="textarea" wire:model="lessonDescription" rows="3" placeholder="Ce que l'étudiant va apprendre dans cette leçon"></textarea>
                        @error('lessonDescription')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <label class="check span-2">
                        <input type="checkbox" wire:model="lessonPreview"> Aperçu gratuit (visible par tout utilisateur connecté, même non inscrit)
                    </label>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" wire:click="closeLessonForm">Annuler</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveLesson">{{ $lessonId ? 'Enregistrer' : 'Ajouter la leçon' }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
