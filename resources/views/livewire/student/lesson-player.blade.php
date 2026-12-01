<div>
    <header class="player-header">
        <div class="container">
            <a href="{{ $enrolled ? route('etudiant.dashboard') : route('courses.show', $course) }}" class="btn btn-icon" style="color:#D6E2F3" aria-label="Quitter le lecteur">
                <x-icon name="arrow-left" />
            </a>
            <span class="logo-chip" style="padding:4px 8px"><img src="{{ asset('images/logo-newlife.png') }}" alt="NewLife Webagence" width="112" height="28"></span>
            <span class="title truncate grow">{{ $course->title }}</span>
            @if ($enrolled && $total > 0)
                @php $pct = (int) round(count($doneIds) * 100 / $total); @endphp
                <div class="player-progress">
                    <div class="progress dark" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progression du cours"><span style="width: {{ $pct }}%"></span></div>
                    <span>{{ count($doneIds) }}/{{ $total }} leçons</span>
                </div>
            @endif
        </div>
    </header>

    <div class="player-layout">
        <div class="player-main">
            <div class="video">
                <iframe src="{{ $lesson->embedUrl() }}" title="{{ $lesson->title }}" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>

            <div class="flex between flex-wrap mt-3">
                <div class="grow">
                    <span class="xs muted">{{ $lesson->section->title }}</span>
                    <h1 style="font-size:24px;margin:2px 0 0">{{ $lesson->title }}</h1>
                </div>
                <div class="flex flex-wrap">
                    @if ($previous)
                        <a href="{{ route('lessons.show', [$course, $previous]) }}" class="btn btn-outline btn-sm"><x-icon name="arrow-left" class="icon-sm" /> Précédente</a>
                    @endif
                    @if ($enrolled)
                        @if ($isDone)
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="uncomplete" title="Marquer comme non terminée"><x-icon name="check-circle" class="icon-sm" style="color:#0E7A4B" /> Terminée</button>
                        @endif
                        <button type="button" class="btn btn-primary btn-sm" wire:click="complete" wire:loading.attr="disabled">
                            {{ $next ? 'Terminer et continuer' : 'Terminer le cours' }} <x-icon name="arrow-right" class="icon-sm" />
                        </button>
                    @elseif ($next && $canLearn)
                        <a href="{{ route('lessons.show', [$course, $next]) }}" class="btn btn-primary btn-sm">Suivante <x-icon name="arrow-right" class="icon-sm" /></a>
                    @endif
                </div>
            </div>

            @unless ($canLearn)
                <div class="flash mt-3" style="background:#FEF1DC;color:#9A5400;border-color:#F8D9A8">
                    <x-icon name="eye" />
                    <span>Vous regardez un aperçu gratuit. <a href="{{ route('courses.show', $course) }}">Voir le cours complet</a></span>
                </div>
            @endunless

            <div class="card mt-3">
                <div class="tabs" role="tablist">
                    <button type="button" role="tab" @class(['tab', 'on' => $tab === 'apercu']) wire:click="$set('tab', 'apercu')">Aperçu</button>
                    <button type="button" role="tab" @class(['tab', 'on' => $tab === 'formateur']) wire:click="$set('tab', 'formateur')">Formateur</button>
                </div>
                @if ($tab === 'apercu')
                    @if ($lesson->description)
                        <div style="white-space:pre-line">{{ $lesson->description }}</div>
                    @else
                        <p class="muted mb-0">Pas de description pour cette leçon.</p>
                    @endif
                @else
                    <div class="flex" style="align-items:flex-start">
                        <span class="avatar avatar-lg">{{ $course->instructor->initials() }}</span>
                        <div>
                            <h3 class="mb-1">{{ $course->instructor->name }}</h3>
                            <p class="muted small mb-0" style="white-space:pre-line">{{ $course->instructor->bio ?: 'Formateur NewLife Academy.' }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <aside class="player-side" aria-label="Programme du cours">
            <h2>Programme du cours</h2>
            <nav class="toc">
                @foreach ($sections as $section)
                    <div class="toc-section">{{ $section->title }}</div>
                    @foreach ($section->lessons as $item)
                        @php
                            $done = in_array($item->id, $doneIds, true);
                            $current = $item->id === $lesson->id;
                            $open = $canLearn || $item->is_preview;
                        @endphp
                        @if ($open)
                            <a href="{{ route('lessons.show', [$course, $item]) }}" @class(['on' => $current]) @if ($current) aria-current="page" @endif>
                        @else
                            <a aria-disabled="true" style="color:#9AA8B6;cursor:not-allowed">
                        @endif
                            <span @class(['toc-state', 'done' => $done, 'current' => $current && ! $done])>
                                @if ($done)<x-icon name="check" class="icon-sm" />@elseif (! $open)<x-icon name="lock" class="icon-sm" />@endif
                            </span>
                            <span class="grow">{{ $item->title }}</span>
                            @if ($item->durationLabel())<span class="xs muted">{{ $item->durationLabel() }}</span>@endif
                        </a>
                    @endforeach
                @endforeach
            </nav>
        </aside>
    </div>
</div>
