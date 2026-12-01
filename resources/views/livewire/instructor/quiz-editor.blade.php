<div>
    <a href="{{ route('formateur.courses.edit', $course) }}" class="small"><x-icon name="arrow-left" class="icon-sm" style="display:inline;vertical-align:-3px" /> {{ $course->title }}</a>

    <div class="dash-head mt-1">
        <div>
            <div class="flex flex-wrap mb-1">
                <span class="badge badge-orange">QCM</span>
                <span class="xs muted">Section : {{ $section->title }}</span>
            </div>
            <h1>{{ $quiz?->title ?? 'Nouveau QCM' }}</h1>
            <p>
                {{ $questions->count() }} question{{ $questions->count() > 1 ? 's' : '' }}
                @if ($attemptsCount) · {{ $attemptsCount }} tentative{{ $attemptsCount > 1 ? 's' : '' }} · {{ $passRate }} % des étudiants l'ont réussi @endif
            </p>
        </div>
        <button type="button" class="btn btn-primary" wire:click="newQuestion"><x-icon name="plus" class="icon-sm" /> Ajouter une question</button>
    </div>

    <div class="quiz-editor-grid">
        <div>
            @forelse ($questions as $q)
                <div class="section-block" wire:key="qq-{{ $q->id }}">
                    <div class="section-block-head">
                        <span class="quiz-num">{{ $loop->iteration }}</span>
                        <strong class="grow">{{ $q->question }}</strong>
                        @if ($q->isMultiple())<span class="badge badge-gray">Choix multiples</span>@endif
                        <button type="button" class="btn btn-icon" wire:click="moveQuestion({{ $q->id }}, -1)" aria-label="Monter la question" @disabled($loop->first)><x-icon name="arrow-up" /></button>
                        <button type="button" class="btn btn-icon" wire:click="moveQuestion({{ $q->id }}, 1)" aria-label="Descendre la question" @disabled($loop->last)><x-icon name="arrow-down" /></button>
                        <button type="button" class="btn btn-icon" wire:click="editQuestion({{ $q->id }})" aria-label="Modifier la question"><x-icon name="edit" /></button>
                        <button type="button" class="btn btn-icon danger" wire:click="deleteQuestion({{ $q->id }})" wire:confirm="Supprimer cette question ?" aria-label="Supprimer la question"><x-icon name="trash" /></button>
                    </div>
                    <ul class="quiz-options" style="padding:12px 16px;margin:0">
                        @foreach ($q->options as $o)
                            <li @class(['quiz-opt', 'is-correct' => $o->is_correct])>
                                <span class="quiz-opt-box {{ $q->isMultiple() ? 'square' : '' }}">@if ($o->is_correct)<x-icon name="check" class="icon-sm" />@endif</span>
                                <span class="grow">{{ $o->label }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($q->explanation)
                        <p class="quiz-expl" style="margin:0 16px 14px"><strong>Explication :</strong> {{ $q->explanation }}</p>
                    @endif
                </div>
            @empty
                <div class="card empty">
                    <x-icon name="check-circle" />
                    Aucune question pour le moment. Le QCM n'apparaît aux étudiants qu'à partir de la première question.
                    <div class="mt-2"><button type="button" class="btn btn-primary" wire:click="newQuestion">Ajouter la première question</button></div>
                </div>
            @endforelse
        </div>

        <aside class="stack">
            <form wire:submit="saveSettings" class="card stack">
                <h2 style="font-size:18px">Paramètres</h2>
                <div class="field">
                    <label class="label" for="qz-title">Titre du QCM</label>
                    <input id="qz-title" class="input @error('title') invalid @enderror" wire:model="title">
                    @error('title')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label class="label" for="qz-score">Score pour valider (%)</label>
                    <input id="qz-score" type="number" min="1" max="100" class="input @error('pass_score') invalid @enderror" wire:model="pass_score">
                    <span class="hint">L'étudiant peut recommencer autant de fois qu'il le souhaite.</span>
                    @error('pass_score')<span class="error">{{ $message }}</span>@enderror
                </div>
                <button type="submit" class="btn btn-outline">Enregistrer</button>
            </form>

            <div class="card card-tight small muted">
                <strong style="color:#0A1F44">Bon à savoir</strong>
                <ul style="margin:8px 0 0;padding-left:18px">
                    <li>Le QCM apparaît à la fin de la section, après ses leçons.</li>
                    <li>Une seule bonne réponse = boutons radio ; plusieurs = cases à cocher (toutes doivent être cochées).</li>
                    <li>Un QCM réussi compte dans la progression et la fin du cours.</li>
                </ul>
            </div>

            @if ($quiz)
                <button type="button" class="btn btn-ghost" style="color:#B42318" wire:click="deleteQuiz" wire:confirm="Supprimer ce QCM, ses questions et les résultats des étudiants ?">
                    <x-icon name="trash" class="icon-sm" /> Supprimer le QCM
                </button>
            @endif
        </aside>
    </div>

    {{-- ============================================ Modale question --}}
    @if ($showForm)
        <div class="modal-backdrop" wire:click.self="closeForm" x-data x-on:keydown.escape.window="$wire.closeForm()">
            <form class="modal" wire:submit="saveQuestion" role="dialog" aria-modal="true" aria-labelledby="q-form-title" style="max-width:640px">
                <div class="modal-head">
                    <h2 id="q-form-title">{{ $questionId ? 'Modifier la question' : 'Nouvelle question' }}</h2>
                    <button type="button" class="btn btn-icon" wire:click="closeForm" aria-label="Fermer"><x-icon name="x" /></button>
                </div>

                <div class="stack">
                    <div class="field">
                        <label class="label" for="q-text">Question</label>
                        <textarea id="q-text" class="textarea @error('question') invalid @enderror" wire:model="question" rows="2" placeholder="Ex. : Quel outil permet de mesurer le trafic d'un site ?"></textarea>
                        @error('question')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <span class="label">Réponses <span class="hint" style="font-weight:400">— cochez la ou les bonnes réponses</span></span>
                        @foreach ($options as $i => $option)
                            <div class="flex" wire:key="opt-{{ $i }}">
                                <label class="check" title="Bonne réponse">
                                    <input type="checkbox" wire:model="options.{{ $i }}.correct" aria-label="Réponse {{ $i + 1 }} correcte">
                                </label>
                                <input class="input grow @error('options.'.$i.'.label') invalid @enderror" wire:model="options.{{ $i }}.label" placeholder="Réponse {{ $i + 1 }}" aria-label="Texte de la réponse {{ $i + 1 }}">
                                <button type="button" class="btn btn-icon danger" wire:click="removeOption({{ $i }})" aria-label="Retirer la réponse {{ $i + 1 }}" @disabled(count($options) <= 2)><x-icon name="trash" /></button>
                            </div>
                            @error('options.'.$i.'.label')<span class="error">{{ $message }}</span>@enderror
                        @endforeach
                        @error('options')<span class="error">{{ $message }}</span>@enderror
                        @if (count($options) < 6)
                            <div><button type="button" class="btn btn-ghost btn-sm" wire:click="addOption"><x-icon name="plus" class="icon-sm" /> Ajouter une réponse</button></div>
                        @endif
                    </div>

                    <div class="field">
                        <label class="label" for="q-expl">Explication (facultatif)</label>
                        <textarea id="q-expl" class="textarea" wire:model="explanation" rows="2" placeholder="Affichée à l'étudiant après la correction"></textarea>
                        @error('explanation')<span class="error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" wire:click="closeForm">Annuler</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveQuestion">{{ $questionId ? 'Enregistrer' : 'Ajouter la question' }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
