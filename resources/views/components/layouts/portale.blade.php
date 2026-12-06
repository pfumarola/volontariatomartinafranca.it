@props(['title' => null, 'description' => null, 'image' => null])
@php
    $here = rtrim(request()->url(), '/');
    $items = collect([
        // Quattro parole, una per pagina. "Iscrivi la tua associazione" è nel piede,
        // nella home e nell'elenco delle associazioni.
        ['label' => testo('menu.progetto'), 'url' => route('progetto')],
        ['label' => testo('menu.associazioni'), 'url' => route('associazioni')],
        ['label' => testo('menu.eventi'), 'url' => route('eventi')],
        ['label' => testo('menu.contatti'), 'url' => route('moduli.contatto')],
    ])->map(fn (array $item) => $item + ['active' => rtrim($item['url'], '/') === $here])->all();
@endphp
<x-layouts.base :title="$title" :description="$description" :image="$image">
    <x-sito.intestazione :items="$items" label="Principale" :cta="testo('menu.pulsante')" :cta-url="route('moduli.volontario')">
        <x-slot:brand>
            <a href="{{ route('home') }}" class="flex min-h-12 min-w-0 items-center gap-2.5 no-underline sm:gap-3" @if ($here === rtrim(route('home'), '/')) aria-current="page" @endif>
                <x-sito.marchio class="text-inchiostro" />
                <span class="flex flex-col leading-[1.1]">
                    <span class="font-display text-[1.125rem] font-medium tracking-[-0.015em] sm:text-[1.25rem]">{{ testo('nome') }}</span>
                    <span class="text-[0.8125rem] text-grigio">{{ testo('luogo') }}</span>
                </span>
            </a>
        </x-slot:brand>
    </x-sito.intestazione>

    <main id="contenuto" class="flex-1">
        {{ $slot }}
    </main>

    <x-sito.piede-portale />
</x-layouts.base>
