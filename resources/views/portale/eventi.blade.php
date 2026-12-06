<x-layouts.portale :title="testo('menu.eventi')" :description="testo('eventi.descrizione')">
    <x-sito.titolo-pagina :title="testo('eventi.titolo')">
        {{ testo('eventi.introduzione') }}
    </x-sito.titolo-pagina>

    <div class="contenitore pb-20 sm:pb-28">
        <form method="get" action="{{ route('eventi') }}" role="search" class="mb-14 grid gap-3 border-y border-linea py-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <label class="campo-etichetta">Cerca
                <input type="search" name="q" value="{{ $term }}" class="campo-input" placeholder="Titolo o parola chiave">
            </label>
            <label class="campo-etichetta">Associazione
                <select name="associazione" class="campo-input">
                    <option value="">Tutte</option>
                    @foreach ($associations as $item)
                        <option value="{{ $item->slug }}" @selected($currentAssociation?->is($item))>{{ $item->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="pulsante-bordo"><x-sito.icona name="cerca" :size="18" />Filtra</button>
        </form>

        @if ($upcoming->isNotEmpty() && $archive->onFirstPage())
            <section class="mb-20">
                <h2 class="t-h2 mb-10">{{ testo('eventi.in_programma') }}</h2>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($upcoming as $post)
                        <x-sito.evento-scheda :post="$post" />
                    @endforeach
                </div>
            </section>
        @endif

        <section>
            <h2 class="t-h3 mb-4">{{ $upcoming->isNotEmpty() ? testo('eventi.archivio') : testo('eventi.archivio_solo') }}</h2>
            <div class="righe">
            @forelse ($archive as $post)
                <x-sito.evento-riga :post="$post" show-association />
            @empty
                <x-sito.vuoto class="mt-6">
                    @if ($term || $currentAssociation)
                        Nessun risultato con questi filtri. <a href="{{ route('eventi') }}" class="link">Togli i filtri</a>.
                    @else
                        {{ testo('eventi.vuoto') }}
                    @endif
                </x-sito.vuoto>
            @endforelse
            </div>

            {{ $archive->links('vendor.pagination.sito') }}
        </section>
    </div>
</x-layouts.portale>
