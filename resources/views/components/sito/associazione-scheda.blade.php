@props(['association'])
{{-- Voce dell'elenco associazioni: riga con linea sottile, il nome si sottolinea al passaggio. --}}
<a href="{{ $association->url() }}" class="group flex min-h-[4.75rem] items-center gap-4 border-t border-linea py-3.5 no-underline">
    <x-sito.logo-associazione :association="$association" size="sm" />
    <span class="flex min-w-0 flex-1 flex-col">
        <span class="voce self-start text-[1.0625rem] leading-[1.3] font-medium group-hover:[background-size:100%_1px] [background-position:0_100%]">{{ $association->name }}</span>
        @if ($association->activity_area)
            <span class="text-sm text-grigio">{{ $association->activity_area->getLabel() }}</span>
        @endif
    </span>
    <x-sito.icona name="freccia-destra" :size="18" class="shrink-0 text-grigio transition-transform duration-150 group-hover:translate-x-[3px]" />
</a>
