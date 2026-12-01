{{--
    Lecteur vidéo NewLife : interface maison au-dessus d'un lecteur YouTube/Vimeo sans ses contrôles.
    Variables : $lesson, $autoplay (bool), $canAdvance (bool : passer à la leçon suivante à la fin), $next (?Lesson)
--}}
<div class="nlp"
     wire:ignore
     x-data="nlPlayer(@js([
        'provider' => $lesson->video_provider,
        'id' => $lesson->video_id,
        'hash' => $lesson->video_hash,
        'autoplay' => $autoplay,
        'canAdvance' => $canAdvance,
     ]))"
     :class="{ 'is-playing': playing, 'is-idle': playing && !controlsVisible, 'is-fullscreen': fullscreen }"
     x-on:mousemove="bump()"
     x-on:touchstart.passive="bump()"
     x-on:keydown="keydown($event)"
     tabindex="0"
     role="region"
     aria-label="Lecteur vidéo : {{ $lesson->title }}">

    {{-- Le lecteur de la plateforme vidéo est injecté ici, sans ses contrôles --}}
    <div class="nlp-frame" aria-hidden="true"><div x-ref="frame"></div></div>

    {{-- Bouclier : intercepte les clics pour qu'on ne puisse pas interagir avec le lecteur d'origine --}}
    <div class="nlp-shield" x-on:click="toggle()" x-on:dblclick="toggleFullscreen()"></div>

    {{-- Couverture : avant la lecture, en pause et à la fin --}}
    <div class="nlp-cover" x-show="!started || ended || error" x-transition.opacity>
        <div class="nlp-brand">
            <img src="{{ asset('images/logo-newlife.png') }}" alt="" width="128" height="32">
            <label class="nlp-switch" title="Lancer les vidéos automatiquement et enchaîner les leçons">
                <input type="checkbox" :checked="autoplay" x-on:change="setAutoplay($event.target.checked)">
                <span class="nlp-switch-ui" aria-hidden="true"></span>
                <span class="nlp-switch-label">Lecture automatique</span>
            </label>
        </div>
        <div class="nlp-cover-body">
            <template x-if="error">
                <p class="nlp-msg">Impossible de charger la vidéo. Vérifiez votre connexion puis rechargez la page.</p>
            </template>

            <template x-if="!error && !ended">
                <div class="center">
                    <button type="button" class="nlp-big" x-on:click="toggle()" :disabled="!ready" aria-label="Lire la vidéo">
                        <span x-show="ready"><x-icon name="play-fill" /></span>
                        <span x-show="!ready" class="nlp-spinner" aria-hidden="true"></span>
                    </button>
                    <p class="nlp-cover-title">{{ $lesson->title }}</p>
                    <p class="nlp-cover-sub" x-show="ready && duration" x-text="fmt(duration)"></p>
                </div>
            </template>

            <template x-if="!error && ended">
                <div class="center">
                    @if ($canAdvance && $next)
                        <p class="nlp-cover-sub">{{ $next['type'] === 'quiz' ? 'Prochaine étape : QCM' : 'Leçon suivante' }}</p>
                        <p class="nlp-cover-title">{{ $next['title'] }}</p>
                        <p class="nlp-cover-sub" x-show="countdown > 0">Lecture dans <strong x-text="countdown"></strong> s</p>
                        <div class="nlp-actions">
                            <button type="button" class="btn btn-ghost nlp-ghost" x-on:click="replay()"><x-icon name="replay" class="icon-sm" /> Revoir</button>
                            <button type="button" class="btn btn-orange" x-on:click="cancelCountdown(); advance()">{{ $next['type'] === 'quiz' ? 'Passer au QCM' : 'Leçon suivante' }} <x-icon name="arrow-right" class="icon-sm" /></button>
                        </div>
                        <button type="button" class="nlp-link" x-show="countdown > 0" x-on:click="cancelCountdown()">Annuler</button>
                    @elseif ($canAdvance)
                        <p class="nlp-cover-title">Dernière leçon du cours terminée !</p>
                        <div class="nlp-actions">
                            <button type="button" class="btn btn-ghost nlp-ghost" x-on:click="replay()"><x-icon name="replay" class="icon-sm" /> Revoir</button>
                            <button type="button" class="btn btn-orange" x-on:click="advance()">Terminer le cours <x-icon name="check" class="icon-sm" /></button>
                        </div>
                    @else
                        <p class="nlp-cover-title">Fin de la vidéo</p>
                        <div class="nlp-actions">
                            <button type="button" class="btn btn-orange" x-on:click="replay()"><x-icon name="replay" class="icon-sm" /> Revoir</button>
                        </div>
                    @endif
                </div>
            </template>
        </div>
    </div>

    {{-- Pause : voile sombre qui masque le titre et les suggestions de la plateforme --}}
    <div class="nlp-paused" x-show="started && !playing && !ended && !buffering && !error" x-on:click="toggle()">
        <button type="button" class="nlp-big" aria-label="Reprendre la lecture"><x-icon name="play-fill" /></button>
    </div>

    <div class="nlp-buffer" x-show="buffering" aria-hidden="true"><span class="nlp-spinner"></span></div>

    {{-- Son coupé par le navigateur lors de la lecture automatique --}}
    <button type="button" class="nlp-unmute" x-show="needsUnmute" x-on:click="toggleMute()">
        <x-icon name="volume-x" class="icon-sm" /> Activer le son
    </button>

    {{-- Barre de contrôle --}}
    <div class="nlp-bar" x-show="started && !error" :class="{ 'is-hidden': !controlsVisible }">
        <input type="range" class="nlp-seek" min="0" :max="duration || 0" step="0.1"
               :value="current" :style="`--p: ${percent()}%`"
               x-on:input="seekInput($event)" x-on:change="seekCommit($event)"
               aria-label="Position dans la vidéo" :aria-valuetext="fmt(current) + ' sur ' + fmt(duration)">

        <div class="nlp-row">
            <button type="button" class="nlp-btn" x-on:click="toggle()" :aria-label="playing ? 'Pause' : 'Lecture'">
                <span x-show="!playing"><x-icon name="play-fill" /></span>
                <span x-show="playing"><x-icon name="pause" /></span>
            </button>
            <button type="button" class="nlp-btn" x-on:click="skip(-10)" aria-label="Reculer de 10 secondes"><x-icon name="back10" /></button>
            <button type="button" class="nlp-btn" x-on:click="skip(10)" aria-label="Avancer de 10 secondes"><x-icon name="fwd10" /></button>

            <div class="nlp-volume">
                <button type="button" class="nlp-btn" x-on:click="toggleMute()" :aria-label="muted ? 'Activer le son' : 'Couper le son'">
                    <span x-show="!muted"><x-icon name="volume" /></span>
                    <span x-show="muted"><x-icon name="volume-x" /></span>
                </button>
                <input type="range" min="0" max="100" step="1" :value="muted ? 0 : volume" :style="`--p: ${muted ? 0 : volume}%`"
                       x-on:input="setVolume($event.target.value)" aria-label="Volume">
            </div>

            <span class="nlp-time"><span x-text="fmt(current)"></span> / <span x-text="fmt(duration)"></span></span>

            <span class="grow"></span>

            <label class="nlp-switch" title="Lancer les vidéos automatiquement et enchaîner les leçons">
                <input type="checkbox" :checked="autoplay" x-on:change="setAutoplay($event.target.checked)">
                <span class="nlp-switch-ui" aria-hidden="true"></span>
                <span class="nlp-switch-label">Lecture auto</span>
            </label>

            <div class="nlp-rates">
                <button type="button" class="nlp-btn nlp-rate-btn" x-on:click="ratesOpen = !ratesOpen" :aria-expanded="ratesOpen" aria-label="Vitesse de lecture">
                    <span x-text="rate + '×'"></span>
                </button>
                <div class="nlp-menu" x-show="ratesOpen" x-on:click.outside="ratesOpen = false" x-transition.opacity>
                    <template x-for="r in rates" :key="r">
                        <button type="button" :class="{ on: r === rate }" x-on:click="setRate(r)" x-text="r === 1 ? 'Normale' : r + '×'"></button>
                    </template>
                </div>
            </div>

            <button type="button" class="nlp-btn" x-on:click="toggleFullscreen()" :aria-label="fullscreen ? 'Quitter le plein écran' : 'Plein écran'">
                <span x-show="!fullscreen"><x-icon name="maximize" /></span>
                <span x-show="fullscreen"><x-icon name="minimize" /></span>
            </button>
        </div>
    </div>
</div>
