<!DOCTYPE html>
<html lang="fr">

<head>
    @include('partials.head')
</head>

<body>
    @php
        $user = auth()->user();
    @endphp
    <div class="dash">
        <aside class="dash-side" x-data="{ open: false }" :class="open && 'open'">
            <div class="side-top">
                <a href="{{ route('home') }}" class="logo-chip" aria-label="NewLife Academy — site public">
                    <img src="{{ asset('images/logo-newlife.png') }}" alt="NewLife Webagence" width="152"
                        height="38">
                </a>
                <button type="button" class="btn btn-icon side-toggle" x-on:click="open = !open" :aria-expanded="open"
                    aria-label="Menu">
                    <x-icon name="menu" />
                </button>
            </div>

            <nav class="side-nav" aria-label="Navigation de l'espace">
                @if ($user->isAdmin())
                    <span class="side-label">Administration</span>
                    <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])><x-icon name="chart" />
                        Tableau de bord</a>
                    <a href="{{ route('admin.users') }}" @class(['on' => request()->routeIs('admin.users')])><x-icon name="users" />
                        Utilisateurs</a>
                    <a href="{{ route('admin.courses') }}" @class(['on' => request()->routeIs('admin.courses')])><x-icon name="book" /> Tous
                        les cours</a>
                    <a href="{{ route('admin.categories') }}" @class(['on' => request()->routeIs('admin.categories')])><x-icon name="tag" />
                        Catégories</a>
                @endif

                @if ($user->hasRole('formateur', 'admin'))
                    <span class="side-label">Espace formateur</span>
                    @unless ($user->isAdmin())
                        <a href="{{ route('formateur.dashboard') }}" @class(['on' => request()->routeIs('formateur.dashboard')])><x-icon name="chart" />
                            Tableau de bord</a>
                    @endunless
                    <a href="{{ route('formateur.courses') }}" @class(['on' => request()->routeIs('formateur.courses*')])><x-icon name="video" />
                        Mes cours</a>
                    <a href="{{ route('formateur.students') }}" @class(['on' => request()->routeIs('formateur.students')])><x-icon name="cap" />
                        Mes étudiants</a>
                @endif

                <span class="side-label">Apprentissage</span>
                <a href="{{ route('etudiant.dashboard') }}" @class(['on' => request()->routeIs('etudiant.*')])><x-icon name="home" /> Mon
                    espace étudiant</a>
                <a href="{{ route('courses.index') }}"><x-icon name="search" /> Catalogue</a>

                <span class="side-label">Compte</span>
                <a href="{{ route('profile') }}" @class(['on' => request()->routeIs('profile')])><x-icon name="user" /> Mon profil</a>
            </nav>

            <div class="side-user">
                <span class="avatar" aria-hidden="true">{{ $user->initials() }}</span>
                <div class="grow">
                    <div class="name truncate">{{ $user->name }}</div>
                    <div class="xs" style="color:#8EA3C4">{{ $user->role->label() }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-icon" aria-label="Se déconnecter"
                        title="Se déconnecter"><x-icon name="logout" /></button>
                </form>
            </div>
        </aside>

        <main class="dash-main" id="contenu">
            {{ $slot }}
        </main>
    </div>

    @include('partials.flash')
    @livewireScripts
</body>

</html>
