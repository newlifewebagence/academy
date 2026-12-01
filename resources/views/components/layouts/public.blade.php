<!DOCTYPE html>
<html lang="fr">

<head>
    @include('partials.head')
</head>

<body>
    <a href="#contenu" class="sr-only">Aller au contenu</a>
    <header class="site-header" x-data="{ open: false }">
        <div class="container">
            <x-logo />
            <button type="button" class="btn btn-icon menu-toggle" x-on:click="open = !open" :aria-expanded="open"
                aria-label="Ouvrir le menu">
                <x-icon name="menu" />
            </button>
            <nav class="site-nav" :class="open && 'open'" aria-label="Navigation principale">
                <a href="{{ route('courses.index') }}" @class(['on' => request()->routeIs('courses.*')])>Catalogue</a>
                <a href="{{ route('home') }}#comment-ca-marche">Comment ça marche</a>
                <a href="{{ route('home') }}#promotions">Nos promotions</a>
            </nav>
            <div class="header-actions" :class="open && 'open'">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">
                        <x-icon name="grid" class="icon-sm" /> Mon espace
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost">Se connecter</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">S'inscrire</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="contenu">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <span class="logo-chip"><img src="{{ asset('images/logo-newlife.png') }}" alt="NewLife Webagence"
                            width="160" height="40"></span>
                    <p class="mt-2" style="max-width:380px">NewLife Academy, l'école de formation en ligne de NewLife
                        Webagence. Des cours vidéo concrets, un suivi personnalisé et un certificat à la clé.</p>
                </div>
                <div>
                    <h3>Plateforme</h3>
                    <ul>
                        <li><a href="{{ route('courses.index') }}">Catalogue des cours</a></li>
                        <li><a href="{{ route('home') }}#comment-ca-marche">Comment ça marche</a></li>
                        <li><a href="{{ route('register') }}">Créer un compte</a></li>
                        <li><a href="{{ route('login') }}">Se connecter</a></li>
                    </ul>
                </div>
                <div>
                    <h3>NewLife Webagence</h3>
                    <ul>
                        <li>Abidjan, Côte d'Ivoire</li>
                        <li><a href="https://newlife-webagence.com" rel="noopener"
                                target="_blank">newlife-webagence.com</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© {{ date('Y') }} NewLife Webagence. Tous droits réservés.</span>
                <span>Former. Accompagner. Certifier.</span>
            </div>
        </div>
    </footer>

    @include('partials.flash')
    @livewireScripts
</body>

</html>
