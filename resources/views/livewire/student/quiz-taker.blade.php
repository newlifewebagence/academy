<div class="player-page">
    <header class="player-header">
        <div class="container">
            <a href="{{ $enrolled ? route('etudiant.dashboard') : route('courses.show', $course) }}" class="btn btn-icon" style="color:#D6E2F3" aria-label="Quitter">
                <x-icon name="arrow-left" />
            </a>
            <span class="logo-chip" style="padding:4px 8px"><img src="{{ asset('images/logo-newlife.png') }}" alt="NewLife Webagence" width="112" height="28"></span>
            <span class="title truncate grow">{{ $course->title }}</span>
            @if ($enrolled && $stats['total'] > 0)
                <div class="player-progress">
                    <div class="progress dark" role="progressbar" aria-valuenow="{{ $stats['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progression du cours"><span style="width: {{ $stats['percent'] }}%"></span></div>
                    <span>{{ $stats['done'] }}/{{ $stats['total'] }} étapes</span>
                </div>
            @endif
        </div>
    </header>

    <div class="player-layout">
        <div class="player-main">
            <div class="quiz-head">
                <span class="badge badge-orange">QCM · {{ $quiz->section->title }}</span>
                <h1>{{ $quiz->title }}</h1>
                <p class="muted mb-0">
                    {{ $questions->count() }} question{{ $questions->count() > 1 ? 's' : '' }} ·
                    {{ $quiz->pass_score }} % de bonnes réponses pour valider
                    @if ($bestScore !== null) · Meilleur score : <strong>{{ $bestScore }} %</strong>@endif
                </p>
            </div>

            {{-- ============================================ Résultat + correction --}}
            @if ($attempt)
                <div @class(['quiz-result', 'is-passed' => $attempt->passed])>
                    <div class="quiz-score">{{ $attempt->score }}<small>%</small></div>
                    <div class="grow">
                        <h2>{{ $attempt->passed ? 'QCM réussi, bravo !' : 'Pas encore validé' }}</h2>
                        <p class="mb-0">
                            {{ $attempt->correct_count }} bonne{{ $attempt->correct_count > 1 ? 's' : '' }} réponse{{ $attempt->correct_count > 1 ? 's' : '' }} sur {{ $attempt->question_count }}.
                            {{ $attempt->passed ? 'Cette étape est validée.' : 'Il faut '.$quiz->pass_score.' % pour valider : relisez la correction et réessayez.' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap">
                        <button type="button" class="btn btn-outline" wire:click="retry"><x-icon name="replay" class="icon-sm" /> Recommencer</button>
                        @if ($next)
                            <a href="{{ $next['url'] }}" class="btn btn-primary">Continuer <x-icon name="arrow-right" class="icon-sm" /></a>
                        @elseif ($enrolled)
                            <a href="{{ route('etudiant.dashboard') }}" class="btn btn-primary">Mon espace <x-icon name="arrow-right" class="icon-sm" /></a>
                        @endif
                    </div>
                </div>

                <ol class="quiz-list">
                    @foreach ($questions as $question)
                        @php
                            $ok = $results[$question->id] ?? false;
                            $given = $attempt->answers[$question->id] ?? [];
                        @endphp
                        <li class="quiz-q" wire:key="r-{{ $question->id }}">
                            <div class="quiz-q-head">
                                <span @class(['quiz-mark', 'ok' => $ok])><x-icon name="{{ $ok ? 'check' : 'x' }}" class="icon-sm" /></span>
                                <p class="quiz-q-text">{{ $question->question }}</p>
                            </div>
                            <ul class="quiz-options">
                                @foreach ($question->options as $option)
                                    @php $chosen = in_array($option->id, $given, true); @endphp
                                    <li @class(['quiz-opt', 'is-correct' => $option->is_correct, 'is-wrong' => $chosen && ! $option->is_correct])>
                                        <span class="quiz-opt-box {{ $question->isMultiple() ? 'square' : '' }}">@if ($chosen)<x-icon name="check" class="icon-sm" />@endif</span>
                                        <span class="grow">{{ $option->label }}</span>
                                        @if ($option->is_correct)<span class="xs bold" style="color:#0E7A4B">Bonne réponse</span>
                                        @elseif ($chosen)<span class="xs bold" style="color:#B42318">Votre réponse</span>@endif
                                    </li>
                                @endforeach
                            </ul>
                            @if ($question->explanation)
                                <p class="quiz-expl"><strong>Explication :</strong> {{ $question->explanation }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>

            {{-- ============================================ Formulaire --}}
            @else
                <form wire:submit="submit">
                    <ol class="quiz-list">
                        @foreach ($questions as $question)
                            @php $multiple = $question->isMultiple(); @endphp
                            <li class="quiz-q" wire:key="q-{{ $question->id }}">
                                <fieldset>
                                    <legend class="quiz-q-head">
                                        <span class="quiz-num">{{ $loop->iteration }}</span>
                                        <span class="quiz-q-text">{{ $question->question }}</span>
                                    </legend>
                                    @if ($multiple)<p class="hint" style="margin:0 0 8px 40px">Plusieurs réponses possibles.</p>@endif
                                    <div class="quiz-options">
                                        @foreach ($question->options as $option)
                                            <label class="quiz-opt quiz-choice">
                                                @if ($multiple)
                                                    <input type="checkbox" value="{{ $option->id }}" wire:model="answers.{{ $question->id }}">
                                                @else
                                                    <input type="radio" name="q{{ $question->id }}" value="{{ $option->id }}" wire:model="answers.{{ $question->id }}">
                                                @endif
                                                <span class="grow">{{ $option->label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            </li>
                        @endforeach
                    </ol>

                    @error('answers')<div class="flash error-flash mb-2" role="alert"><x-icon name="x" /> {{ $message }}</div>@enderror

                    <div class="flex between flex-wrap">
                        @if ($previous)
                            <a href="{{ $previous['url'] }}" class="btn btn-outline"><x-icon name="arrow-left" class="icon-sm" /> Revoir la leçon</a>
                        @else
                            <span></span>
                        @endif
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="submit">Valider mes réponses</span>
                            <span wire:loading wire:target="submit">Correction…</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>

        @include('partials.course-toc', ['items' => $items, 'stats' => $stats, 'canLearn' => true, 'currentType' => 'quiz', 'currentId' => $quiz->id])
    </div>
</div>
