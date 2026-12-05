@props(['association'])
<a href="{{ $association->url() }}" class="flex min-h-[4.5rem] items-center gap-3.5 rounded-2xl border border-linea bg-white px-4 py-3.5 no-underline transition-colors hover:border-inchiostro">
    <x-sito.logo-associazione :association="$association" size="sm" />
    <span class="flex min-w-0 flex-col">
        <span class="leading-[1.25] font-semibold">{{ $association->name }}</span>
        @if ($association->activity_area)
            <span class="text-[0.8125rem] text-grigio">{{ $association->activity_area->getLabel() }}</span>
        @endif
    </span>
</a>
