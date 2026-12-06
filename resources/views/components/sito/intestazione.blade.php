@props([
    'items' => [],
    'label' => 'Principale',
    'cta' => null,
    'ctaUrl' => null,
])
{{--
    Intestazione con menu. Da 1280 px in su le voci stanno in riga; sotto,
    il pulsante "Menu" apre un pannello che occupa lo schermo SOTTO
    l'intestazione, che resta visibile con il pulsante "Chiudi".
    Da 640 px il pulsante d'azione resta accanto a "Menu".
    Il pannello è chiuso di default: senza JavaScript le voci si vedono
    in elenco (vedi .no-js in app.css), mai sovrapposte alla pagina.
--}}
@php
    $menuId = 'menu-'.\Illuminate\Support\Str::slug($label);
    // Stima della larghezza del menu in riga (nome, voci, pulsante): oltre la soglia
    // il menu resta compatto fino a 1536 px invece di andare a capo a 1280.
    $lunghezza = mb_strlen(preg_replace('/\s+/u', ' ', trim(strip_tags((string) $brand))))
        + collect($items)->sum(fn (array $item): int => mb_strlen($item['label']) + 4)
        + ($cta ? mb_strlen($cta) + 6 : 0);
    $menuLargo = $lunghezza > 125;
@endphp
<header data-menu @if ($menuLargo) data-menu-largo @endif class="sticky top-0 z-40 border-b border-linea bg-fondo no-js:static">
    <div class="contenitore flex min-h-[4.25rem] items-center justify-between gap-x-3 gap-y-2 py-2.5 no-js:flex-wrap desk:min-h-[4.75rem] desk:gap-x-8">
        {{ $brand }}

        <div class="flex shrink-0 items-center gap-2 desk:hidden no-js:hidden">
            @if ($cta)
                <a href="{{ $ctaUrl }}" class="pulsante-pieno hidden min-h-11 px-5 sm:inline-flex">{{ $cta }}</a>
            @endif
            <button type="button" data-menu-pulsante aria-expanded="false" aria-controls="{{ $menuId }}"
                class="menu-pulsante pulsante-bordo group min-h-11 gap-2.5 px-4">
                <span class="relative block h-3 w-[1.125rem]" aria-hidden="true">
                    <span class="absolute top-0 left-0 h-[1.5px] w-full bg-current transition-transform duration-200 group-aria-expanded:top-[5px] group-aria-expanded:rotate-45"></span>
                    <span class="absolute top-[5px] left-0 h-[1.5px] w-full bg-current transition-opacity duration-150 group-aria-expanded:opacity-0"></span>
                    <span class="absolute top-[10px] left-0 h-[1.5px] w-full bg-current transition-transform duration-200 group-aria-expanded:top-[5px] group-aria-expanded:-rotate-45"></span>
                </span>
                <span data-menu-etichetta>Menu</span>
            </button>
        </div>

        <nav id="{{ $menuId }}" aria-label="{{ $label }}" data-menu-pannello class="menu-pannello">
            <div class="contenitore flex min-h-full flex-col pt-2 pb-8 desk:max-w-none desk:flex-row desk:items-center desk:gap-8 desk:p-0 no-js:px-0">
                <ul class="righe desk:flex desk:items-center desk:gap-7 desk:[&>*]:border-0">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active'] ?? false) aria-current="page" @endif
                                class="voce group/voce relative flex min-h-14 items-center justify-between gap-4 font-display text-[1.375rem] tracking-[-0.015em] text-inchiostro [background-image:none] aria-[current=page]:text-rosso desk:min-h-11 desk:whitespace-nowrap desk:font-sans desk:text-[0.9375rem] desk:font-medium desk:tracking-normal desk:text-ardesia desk:[background-image:linear-gradient(currentColor,currentColor)] desk:hover:text-inchiostro desk:aria-[current=page]:text-inchiostro desk:aria-[current=page]:after:absolute desk:aria-[current=page]:after:inset-x-0 desk:aria-[current=page]:after:bottom-1.5 desk:aria-[current=page]:after:h-0.5 desk:aria-[current=page]:after:bg-inchiostro">
                                {{ $item['label'] }}
                                <x-sito.icona name="freccia-destra" :size="20" class="shrink-0 text-grigio desk:hidden" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($cta)
                    <a href="{{ $ctaUrl }}" class="pulsante-pieno mt-8 w-full sm:hidden no-js:sm:inline-flex no-js:sm:w-auto desk:mt-0 desk:inline-flex desk:min-h-11 desk:w-auto desk:px-5">{{ $cta }}</a>
                @endif

                @isset($extra)
                    <div class="mt-auto pt-10 desk:hidden">{{ $extra }}</div>
                @endisset
            </div>
        </nav>
    </div>
</header>
