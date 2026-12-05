<x-layouts.associazione title="Documenti">
    <x-sito.titolo-pagina title="Documenti">
        Statuto, bilanci, moduli e altri documenti dell'associazione da scaricare.
    </x-sito.titolo-pagina>

    <div class="contenitore pb-16 sm:pb-20">
        @if ($documents->isNotEmpty())
            <div class="max-w-4xl rounded-[1.25rem] border border-linea bg-white p-5 sm:p-7">
                @if ($documents->count() > 6)
                    <div hidden class="mb-4">
                        <label for="filtro-documenti" class="sr-only">Cerca tra i documenti</label>
                        <div class="relative">
                            <x-sito.icona name="cerca" :size="18" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-grigio" />
                            <input id="filtro-documenti" type="search" data-filtro="elenco-documenti" placeholder="Cerca tra i documenti" class="campo-input pl-10">
                        </div>
                    </div>
                @endif
                <x-sito.documenti-elenco :documents="$documents" id="elenco-documenti" />
                <p id="elenco-documenti-vuoto" hidden class="border-t border-linea pt-4 text-grigio">Nessun documento con questo nome.</p>
            </div>
        @else
            <x-sito.vuoto>Ancora nessun documento pubblicato.</x-sito.vuoto>
        @endif
    </div>
</x-layouts.associazione>
