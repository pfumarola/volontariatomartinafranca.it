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
    Il pannello è chiuso di default: senza JavaScript le voci si vedono
    in elenco (vedi .no-js in app.css), mai sovrapposte alla pagina.
--}}
<header data-menu class="sticky top-0 z-40 border-b border-linea bg-pietra no-js:static">
    <div class="contenitore flex items-center justify-between gap-x-3 gap-y-2 py-3 no-js:flex-wrap xl:gap-x-6 xl:py-4">
        {{ $brand }}

        <button type="button" data-menu-pulsante aria-expanded="false" aria-controls="menu-{{ \Illuminate\Support\Str::slug($label) }}"
            class="menu-pulsante group inline-flex min-h-12 shrink-0 items-center gap-2.5 rounded-full border-[1.5px] border-inchiostro pr-4 pl-3.5 font-semibold transition-colors hover:bg-inchiostro hover:text-white aria-expanded:bg-inchiostro aria-expanded:text-white">
            <span class="relative block h-3.5 w-5" aria-hidden="true">
                <span class="absolute top-0 left-0 h-0.5 w-5 rounded bg-current transition-transform group-aria-expanded:top-1.5 group-aria-expanded:rotate-45"></span>
                <span class="absolute top-1.5 left-0 h-0.5 w-5 rounded bg-current transition-opacity group-aria-expanded:opacity-0"></span>
                <span class="absolute top-3 left-0 h-0.5 w-5 rounded bg-current transition-transform group-aria-expanded:top-1.5 group-aria-expanded:-rotate-45"></span>
            </span>
            <span data-menu-etichetta>Menu</span>
        </button>

        <nav id="menu-{{ \Illuminate\Support\Str::slug($label) }}" aria-label="{{ $label }}" data-menu-pannello class="menu-pannello">
            <div class="contenitore flex min-h-full flex-col pt-2 pb-8 xl:max-w-none xl:flex-row xl:items-center xl:gap-7 xl:p-0 no-js:px-0">
                <ul class="divide-y divide-linea border-b border-linea xl:flex xl:items-center xl:gap-6 xl:divide-y-0 xl:border-0">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active'] ?? false) aria-current="page" @endif
                                class="group/voce flex min-h-15 items-center justify-between gap-4 py-2 font-display text-[1.625rem] leading-tight font-bold no-underline hover:text-rosso aria-[current=page]:text-rosso xl:min-h-11 xl:py-0 xl:font-sans xl:text-[0.9375rem] xl:font-medium xl:aria-[current=page]:underline xl:aria-[current=page]:decoration-2 xl:aria-[current=page]:underline-offset-8">
                                {{ $item['label'] }}
                                <x-sito.icona name="freccia-destra" :size="22" class="shrink-0 text-grigio transition-transform group-hover/voce:translate-x-1 xl:hidden" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($cta)
                    <a href="{{ $ctaUrl }}" class="pulsante-rosso mt-8 w-full xl:mt-0 xl:min-h-11 xl:w-auto xl:px-5 xl:text-[0.9375rem]">{{ $cta }}</a>
                @endif

                @isset($extra)
                    <div class="mt-auto pt-10 xl:hidden">{{ $extra }}</div>
                @endisset
            </div>
        </nav>
    </div>
</header>
