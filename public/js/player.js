/*
 * Lecteur vidéo NewLife Academy.
 * Pilote un lecteur YouTube ou Vimeo sans ses contrôles d'origine : toute l'interface
 * (lecture, barre de progression, volume, vitesse, plein écran) est celle de NewLife.
 * Un écran de couverture masque la vidéo avant la lecture, en pause et à la fin.
 */
(function () {
    'use strict';

    var scripts = {};
    function loadScript(src) {
        if (!scripts[src]) {
            scripts[src] = new Promise(function (resolve, reject) {
                var s = document.createElement('script');
                s.src = src;
                s.async = true;
                s.onload = resolve;
                s.onerror = reject;
                document.head.appendChild(s);
            });
        }
        return scripts[src];
    }

    // ------------------------------------------------------------------ YouTube
    function youtubeAdapter(el, cfg, ui) {
        var player = null;
        var timer = null;

        function tick() {
            stop();
            timer = setInterval(function () {
                ui.onTime(player.getCurrentTime(), player.getDuration());
            }, 250);
        }
        function stop() {
            clearInterval(timer);
            if (player && player.getCurrentTime) ui.onTime(player.getCurrentTime(), player.getDuration());
        }

        function boot() {
            player = new YT.Player(el, {
                host: 'https://www.youtube-nocookie.com',
                videoId: cfg.id,
                width: '100%',
                height: '100%',
                playerVars: {
                    controls: 0, disablekb: 1, fs: 0, rel: 0, iv_load_policy: 3,
                    playsinline: 1, modestbranding: 1, cc_load_policy: 0, autoplay: 0,
                    origin: window.location.origin
                },
                events: {
                    onReady: function () { ui.onReady(player.getDuration()); },
                    onStateChange: function (e) {
                        var S = YT.PlayerState;
                        if (e.data === S.PLAYING) { ui.onState('playing'); tick(); }
                        else if (e.data === S.PAUSED) { ui.onState('paused'); stop(); }
                        else if (e.data === S.ENDED) { ui.onState('ended'); stop(); }
                        else if (e.data === S.BUFFERING) { ui.onState('buffering'); }
                    },
                    onError: function () { ui.onError(); }
                }
            });
        }

        if (window.YT && window.YT.Player) {
            boot();
        } else {
            var previous = window.onYouTubeIframeAPIReady;
            window.onYouTubeIframeAPIReady = function () { if (previous) previous(); boot(); };
            loadScript('https://www.youtube.com/iframe_api').catch(function () { ui.onError(); });
        }

        return {
            play: function () { if (player && player.playVideo) player.playVideo(); },
            pause: function () { if (player && player.pauseVideo) player.pauseVideo(); },
            seek: function (t) { if (player) { player.seekTo(t, true); ui.onTime(t); } },
            volume: function (v) { if (player) { player.setVolume(v); if (v > 0) player.unMute(); } },
            mute: function () { if (player) player.mute(); },
            unmute: function () { if (player) player.unMute(); },
            rate: function (r) { if (player) player.setPlaybackRate(r); }
        };
    }

    // -------------------------------------------------------------------- Vimeo
    function vimeoAdapter(el, cfg, ui) {
        var player = null;

        loadScript('https://player.vimeo.com/api/player.js').then(function () {
            var opts = {
                controls: false, dnt: true, playsinline: true, title: false,
                byline: false, portrait: false, keyboard: false, pip: false
            };
            if (cfg.hash) opts.url = 'https://vimeo.com/' + cfg.id + '/' + cfg.hash;
            else opts.id = Number(cfg.id);

            player = new Vimeo.Player(el, opts);
            player.ready().then(function () { return player.getDuration(); })
                .then(function (d) { ui.onReady(d); })
                .catch(function () { ui.onError(); });
            player.on('play', function () { ui.onState('playing'); });
            player.on('pause', function () { ui.onState('paused'); });
            player.on('ended', function () { ui.onState('ended'); });
            player.on('bufferstart', function () { ui.onState('buffering'); });
            player.on('timeupdate', function (d) { ui.onTime(d.seconds, d.duration); });
        }).catch(function () { ui.onError(); });

        function safe(p) { if (p && p.catch) p.catch(function () {}); }

        return {
            play: function () { if (player) safe(player.play()); },
            pause: function () { if (player) safe(player.pause()); },
            seek: function (t) { if (player) { safe(player.setCurrentTime(t)); ui.onTime(t); } },
            volume: function (v) { if (player) { safe(player.setVolume(v / 100)); if (v > 0) safe(player.setMuted(false)); } },
            mute: function () { if (player) safe(player.setMuted(true)); },
            unmute: function () { if (player) safe(player.setMuted(false)); },
            rate: function (r) { if (player) safe(player.setPlaybackRate(r)); }
        };
    }

    function format(t) {
        t = Math.max(0, Math.floor(t || 0));
        var h = Math.floor(t / 3600), m = Math.floor((t % 3600) / 60), s = t % 60;
        var mm = h ? String(m).padStart(2, '0') : String(m);
        return (h ? h + ':' : '') + mm + ':' + String(s).padStart(2, '0');
    }

    // ------------------------------------------------------------- Composant Alpine
    window.nlPlayer = function (cfg) {
        return {
            adapter: null,
            ready: false,
            error: false,
            playing: false,
            buffering: false,
            started: false,
            ended: false,
            current: 0,
            duration: 0,
            volume: 100,
            muted: false,
            rate: 1,
            rates: [0.75, 1, 1.25, 1.5, 1.75, 2],
            ratesOpen: false,
            controlsVisible: true,
            hideTimer: null,
            fullscreen: false,
            autoplay: !!cfg.autoplay,
            needsUnmute: false,
            countdown: 0,
            countdownTimer: null,
            seeking: false,

            init: function () {
                var self = this;
                var factory = cfg.provider === 'vimeo' ? vimeoAdapter : youtubeAdapter;
                this.adapter = factory(this.$refs.frame, cfg, this);
                document.addEventListener('fullscreenchange', function () {
                    self.fullscreen = document.fullscreenElement === self.$root;
                });
            },

            // --- Événements envoyés par l'adaptateur
            onReady: function (duration) {
                this.ready = true;
                this.duration = duration || 0;
                if (this.autoplay) this.autoStart();
            },
            onState: function (state) {
                this.buffering = state === 'buffering';
                if (state === 'buffering') return;
                this.playing = state === 'playing';
                if (state === 'playing') {
                    this.started = true;
                    this.ended = false;
                    this.cancelCountdown();
                    this.bump();
                } else {
                    this.controlsVisible = true;
                }
                if (state === 'ended') {
                    this.ended = true;
                    this.current = this.duration;
                    this.onEnded();
                }
            },
            onTime: function (t, d) {
                if (!this.seeking) this.current = t || 0;
                if (d) this.duration = d;
            },
            onError: function () { this.error = true; },

            // --- Lecture automatique (le navigateur peut bloquer le son : on relance en muet)
            autoStart: function () {
                var self = this;
                this.adapter.play();
                setTimeout(function () {
                    if (!self.playing && !self.started) {
                        self.adapter.mute();
                        self.muted = true;
                        self.needsUnmute = true;
                        self.adapter.play();
                    }
                }, 1500);
            },
            setAutoplay: function (on) {
                this.autoplay = on;
                if (this.$wire) this.$wire.setAutoplay(on);
                if (!on) this.cancelCountdown();
            },

            // --- Fin de la vidéo
            onEnded: function () {
                var self = this;
                if (!this.autoplay || !cfg.canAdvance) return;
                this.countdown = 5;
                this.countdownTimer = setInterval(function () {
                    self.countdown--;
                    if (self.countdown <= 0) {
                        self.cancelCountdown();
                        self.advance();
                    }
                }, 1000);
            },
            cancelCountdown: function () {
                clearInterval(this.countdownTimer);
                this.countdownTimer = null;
                this.countdown = 0;
            },
            advance: function () {
                if (this.$wire) this.$wire.complete();
            },
            replay: function () {
                this.cancelCountdown();
                this.adapter.seek(0);
                this.adapter.play();
            },

            // --- Commandes
            toggle: function () {
                if (!this.ready) return;
                if (this.ended) return this.replay();
                if (this.playing) this.adapter.pause(); else this.adapter.play();
            },
            skip: function (delta) {
                this.seekTo(Math.min(Math.max(this.current + delta, 0), this.duration || 0));
                this.bump();
            },
            seekTo: function (t) {
                this.current = Number(t);
                this.adapter.seek(Number(t));
            },
            seekInput: function (e) {
                this.seeking = true;
                this.current = Number(e.target.value);
            },
            seekCommit: function (e) {
                this.seeking = false;
                this.seekTo(e.target.value);
            },
            setVolume: function (v) {
                this.volume = Number(v);
                this.muted = this.volume === 0;
                this.needsUnmute = false;
                this.adapter.volume(this.volume);
            },
            toggleMute: function () {
                if (this.muted) {
                    this.adapter.unmute();
                    if (this.volume === 0) this.setVolume(60);
                    this.muted = false;
                } else {
                    this.adapter.mute();
                    this.muted = true;
                }
                this.needsUnmute = false;
            },
            setRate: function (r) {
                this.rate = r;
                this.ratesOpen = false;
                this.adapter.rate(r);
            },
            toggleFullscreen: function () {
                var el = this.$root;
                if (document.fullscreenElement) {
                    document.exitFullscreen();
                } else if (el.requestFullscreen) {
                    el.requestFullscreen().catch(function () {});
                } else if (el.webkitRequestFullscreen) {
                    el.webkitRequestFullscreen();
                }
            },

            // --- Affichage des contrôles
            bump: function () {
                var self = this;
                this.controlsVisible = true;
                clearTimeout(this.hideTimer);
                if (this.playing) {
                    this.hideTimer = setTimeout(function () {
                        if (self.playing && !self.ratesOpen) self.controlsVisible = false;
                    }, 2500);
                }
            },
            keydown: function (e) {
                var key = e.key;
                if (key === ' ' || key === 'k' || key === 'K') { e.preventDefault(); this.toggle(); }
                else if (key === 'ArrowRight') { e.preventDefault(); this.skip(10); }
                else if (key === 'ArrowLeft') { e.preventDefault(); this.skip(-10); }
                else if (key === 'm' || key === 'M') { this.toggleMute(); }
                else if (key === 'f' || key === 'F') { this.toggleFullscreen(); }
                this.bump();
            },

            // --- Affichage
            fmt: format,
            percent: function () {
                return this.duration ? Math.min(100, (this.current / this.duration) * 100) : 0;
            }
        };
    };
})();
