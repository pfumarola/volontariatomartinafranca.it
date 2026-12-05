@props(['date', 'size' => 'md'])
{{-- Giorno grande e mese in rosso, come nella proposta grafica. --}}
<span {{ $attributes->class(['inline-flex flex-col items-center text-center leading-[1.05]']) }}>
    <span @class(['font-display font-extrabold', 'text-[1.625rem]' => $size === 'md', 'text-[2.125rem]' => $size === 'lg'])>{{ $date->translatedFormat('j') }}</span>
    <span class="text-xs font-semibold text-rosso uppercase">{{ $date->translatedFormat('M') }}</span>
    @if (! $date->isCurrentYear())
        <span class="mt-0.5 text-[0.6875rem] font-medium text-grigio">{{ $date->year }}</span>
    @endif
</span>
