@props(['course'])
@php
    $color = $course->category?->color ?? '#0B4DA2';
    $initials = \Illuminate\Support\Str::of($course->title)
        ->explode(' ')
        ->filter(fn($w) => mb_strlen($w) > 2)
        ->take(2)
        ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
@endphp
<div {{ $attributes->class(['thumb'])->style(['background: linear-gradient(135deg, '.$color.', #1597CF)']) }}>
    @if ($course->thumbnailUrl())
        <img src="{{ $course->thumbnailUrl() }}" alt="" loading="lazy">
    @else
        <span class="thumb-initials" aria-hidden="true">{{ $initials ?: 'NL' }}</span>
    @endif
    {{ $slot }}
</div>
