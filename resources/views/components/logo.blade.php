@props(['href' => null, 'tag' => true])
<a href="{{ $href ?? route('home') }}" {{ $attributes->merge(['class' => 'logo']) }}
    aria-label="NewLife Académie — accueil">
    <img src="{{ asset('images/logo-newlife.png') }}" alt="NewLife Webagence" width="176" height="44">
    @if ($tag)
        <span class="logo-tag">Academy</span>
    @endif
</a>
