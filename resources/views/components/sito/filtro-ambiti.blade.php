@props(['areas', 'current' => null])
{{-- Filtro per ambito: semplici link, funziona anche senza JavaScript. --}}
@php($chip = 'flex min-h-11 items-center rounded-controllo border border-linea px-4 text-[0.9375rem] whitespace-nowrap text-ardesia no-underline transition-colors duration-150 hover:border-bordo hover:text-inchiostro aria-[current=page]:border-inchiostro aria-[current=page]:bg-inchiostro aria-[current=page]:text-white')
<nav aria-label="Filtra per ambito" {{ $attributes->class(['-mx-5 overflow-x-auto px-5 sm:mx-0 sm:px-0']) }}>
    <ul class="flex w-max gap-2 sm:w-auto sm:flex-wrap">
        <li>
            <a href="{{ route('associazioni') }}" @if (! $current) aria-current="page" @endif class="{{ $chip }}">Tutte</a>
        </li>
        @foreach ($areas as $area)
            <li>
                <a href="{{ route('associazioni', ['ambito' => $area->value]) }}" @if ($current === $area) aria-current="page" @endif class="{{ $chip }}">{{ $area->getLabel() }}</a>
            </li>
        @endforeach
    </ul>
</nav>
