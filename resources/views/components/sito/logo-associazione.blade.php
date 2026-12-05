@props(['association', 'size' => 'md'])
@php
    $box = match ($size) {
        'sm' => 'size-11 rounded-xl text-sm',
        'lg' => 'size-20 rounded-2xl text-2xl',
        default => 'size-12 rounded-[0.875rem] text-base',
    };
@endphp
@if ($url = $association->logoUrl())
    <img src="{{ $url }}" alt="" {{ $attributes->class([$box, 'shrink-0 border border-linea bg-white object-contain p-1']) }} loading="lazy">
@else
    <span aria-hidden="true" {{ $attributes->class([$box, 'flex shrink-0 items-center justify-center border border-linea bg-white font-display font-extrabold text-blu']) }}>{{ $association->initials() }}</span>
@endif
