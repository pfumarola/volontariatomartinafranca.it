@props(['date', 'size' => 'md'])
{{-- Giorno grande e mese sotto, per scorrere gli elenchi a colpo d'occhio. --}}
<span {{ $attributes->class(['inline-flex flex-col items-center text-center leading-none']) }}>
    <span @class(['font-display tracking-[-0.03em]', 'text-[1.75rem]' => $size === 'md', 'text-[2.375rem]' => $size === 'lg'])>{{ $date->translatedFormat('j') }}</span>
    <span class="mt-1 text-[0.8125rem] font-medium text-grigio">{{ $date->translatedFormat('M') }}@unless ($date->isCurrentYear()) {{ $date->year }}@endunless</span>
</span>
