<!DOCTYPE html>
<html lang="fr">

<head>
    @include('partials.head')
</head>

<body>
    {{ $slot }}
    @include('partials.flash')
    @livewireScripts
</body>

</html>
