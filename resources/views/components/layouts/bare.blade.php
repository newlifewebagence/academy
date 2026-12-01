<!DOCTYPE html>
<html lang="fr">

<head>
    @include('partials.head')
</head>

<body>
    {{ $slot }}
    @include('partials.flash')
    @if (request()->routeIs('lessons.show'))
        <script src="{{ asset('js/player.js') }}?v={{ filemtime(public_path('js/player.js')) }}"></script>
    @endif
    @livewireScripts
</body>

</html>
