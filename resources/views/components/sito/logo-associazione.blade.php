@props(['association', 'size' => 'md'])
@php
    $box = match ($size) {
        'sm' => 'size-11 rounded-controllo text-sm',
        'lg' => 'size-20 rounded-pannello text-2xl',
        default => 'size-12 rounded-controllo text-base',
    };
@endphp
@if ($url = $association->logoUrl())
    <img src="{{ $url }}" alt="" {{ $attributes->class([$box, 'shrink-0 border border-linea bg-white object-contain p-1']) }} loading="lazy">
@else
    <span aria-hidden="true" {{ $attributes->class([$box, 'flex shrink-0 items-center justify-center border border-linea bg-superficie font-display font-medium tracking-[-0.02em] text-ardesia']) }}>{{ $association->initials() }}</span>
@endif
