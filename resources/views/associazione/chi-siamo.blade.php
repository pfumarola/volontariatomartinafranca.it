<x-layouts.associazione title="Chi siamo">
    <x-sito.titolo-pagina title="Chi siamo" :eyebrow="$association->activity_area?->getLabel()">
        {{ $association->short_description }}
    </x-sito.titolo-pagina>

    <div class="contenitore grid gap-14 pb-20 sm:pb-28 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-7">
            @if (\App\Support\TestoRicco::isEmpty($association->about))
                <x-sito.vuoto>L'associazione non ha ancora scritto la sua presentazione.</x-sito.vuoto>
            @else
                <div class="testo text-lg">{{ \App\Support\TestoRicco::render($association->about) }}</div>
            @endif
        </div>
        <aside class="self-start lg:col-span-4 lg:col-start-9">
            <h2 class="t-h3 mb-4">Dove trovarci</h2>
            <x-sito.recapiti :association="$association" />
        </aside>
    </div>
</x-layouts.associazione>
