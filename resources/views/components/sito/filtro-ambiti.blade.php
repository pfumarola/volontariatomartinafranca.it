@props(['areas', 'current' => null])
{{-- Filtro per ambito: semplici link, funziona anche senza JavaScript. --}}
<nav aria-label="Filtra per ambito" {{ $attributes->class(['-mx-5 overflow-x-auto px-5 sm:mx-0 sm:px-0']) }}>
    <ul class="flex w-max gap-2 sm:w-auto sm:flex-wrap">
        <li>
            <a href="{{ route('associazioni') }}" @if (! $current) aria-current="page" @endif
                class="flex min-h-11 items-center rounded-full border border-bordo px-[1.125rem] text-[0.9375rem] whitespace-nowrap no-underline hover:border-inchiostro aria-[current=page]:border-inchiostro aria-[current=page]:bg-inchiostro aria-[current=page]:font-semibold aria-[current=page]:text-white">Tutte</a>
        </li>
        @foreach ($areas as $area)
            <li>
                <a href="{{ route('associazioni', ['ambito' => $area->value]) }}" @if ($current === $area) aria-current="page" @endif
                    class="flex min-h-11 items-center rounded-full border border-bordo px-[1.125rem] text-[0.9375rem] whitespace-nowrap no-underline hover:border-inchiostro aria-[current=page]:border-inchiostro aria-[current=page]:bg-inchiostro aria-[current=page]:font-semibold aria-[current=page]:text-white">{{ $area->getLabel() }}</a>
            </li>
        @endforeach
    </ul>
</nav>
