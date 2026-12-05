<x-layouts.associazione title="Chi siamo">
    <x-sito.titolo-pagina title="Chi siamo" :eyebrow="$association->activity_area?->getLabel()">
        {{ $association->short_description }}
    </x-sito.titolo-pagina>

    <div class="contenitore grid gap-10 pb-16 sm:pb-20 lg:grid-cols-[1.5fr_1fr]">
        <div>
            @if (\App\Support\TestoRicco::isEmpty($association->about))
                <x-sito.vuoto>L'associazione non ha ancora scritto la sua presentazione.</x-sito.vuoto>
            @else
                <div class="testo text-lg">{{ \App\Support\TestoRicco::render($association->about) }}</div>
            @endif
        </div>
        <aside class="su-scuro self-start rounded-[1.25rem] bg-blu p-6 text-white sm:p-7">
            <h2 class="mb-4 font-display text-2xl font-extrabold">Dove trovarci</h2>
            <x-sito.recapiti :association="$association" />
        </aside>
    </div>
</x-layouts.associazione>
