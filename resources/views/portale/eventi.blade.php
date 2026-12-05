<x-layouts.portale title="Eventi" description="Gli eventi e le notizie di tutte le associazioni di volontariato di Martina Franca.">
    <x-sito.titolo-pagina title="Eventi della rete" eyebrow="Da tutte le associazioni">
        Incontri, raccolte e giornate in piazza organizzati dalle associazioni, con le notizie più recenti.
    </x-sito.titolo-pagina>

    <div class="contenitore pb-16 sm:pb-20">
        <form method="get" action="{{ route('eventi') }}" role="search" class="mb-10 grid gap-3 rounded-[1.25rem] border border-linea bg-white p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:p-5">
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
            <button type="submit" class="pulsante-pieno"><x-sito.icona name="cerca" :size="18" />Filtra</button>
        </form>

        @if ($upcoming->isNotEmpty() && $archive->onFirstPage())
            <section class="mb-14">
                <h2 class="titolo-display mb-6 text-[1.75rem] sm:text-4xl">In programma</h2>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($upcoming as $post)
                        <x-sito.evento-scheda :post="$post" />
                    @endforeach
                </div>
            </section>
        @endif

        <section>
            <h2 class="titolo-display mb-2 text-[1.75rem] sm:text-4xl">{{ $upcoming->isNotEmpty() ? 'Già passati e notizie' : 'Notizie ed eventi passati' }}</h2>
            @forelse ($archive as $post)
                <x-sito.evento-riga :post="$post" show-association />
            @empty
                <x-sito.vuoto class="mt-6">
                    @if ($term || $currentAssociation)
                        Nessun risultato con questi filtri. <a href="{{ route('eventi') }}" class="font-semibold">Togli i filtri</a>.
                    @else
                        Ancora nessuna notizia pubblicata.
                    @endif
                </x-sito.vuoto>
            @endforelse

            {{ $archive->links('vendor.pagination.sito') }}
        </section>
    </div>
</x-layouts.portale>
