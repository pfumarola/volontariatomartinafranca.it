<x-layouts.associazione title="Eventi">
    <x-sito.titolo-pagina title="Eventi e notizie" />

    <div class="contenitore pb-20 sm:pb-28">
        @if ($years->count() > 1 || $term || $archive->total() > config('portale.per_pagina'))
            <form method="get" action="{{ $association->url('eventi') }}" role="search" class="mb-12 grid gap-3 border-y border-linea py-5 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
                <label class="campo-etichetta">Cerca
                    <input type="search" name="q" value="{{ $term }}" class="campo-input" placeholder="Titolo o parola chiave">
                </label>
                <label class="campo-etichetta">Anno
                    <select name="anno" class="campo-input">
                        <option value="">Tutti</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected($currentYear === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="pulsante-bordo"><x-sito.icona name="cerca" :size="18" />Filtra</button>
            </form>
        @endif

        @if ($upcoming->isNotEmpty() && $archive->onFirstPage() && ! $currentYear)
            <section class="mb-16">
                <h2 class="t-h3 mb-4">In programma</h2>
                <div class="righe">
                @foreach ($upcoming as $post)
                    @php($post->setRelation('association', $association))
                    <x-sito.evento-riga :post="$post" />
                @endforeach
                </div>
            </section>
        @endif

        <section>
            @if ($upcoming->isNotEmpty())
                <h2 class="t-h3 mb-4">Archivio</h2>
            @endif
            <div class="righe">
            @forelse ($archive as $post)
                @php($post->setRelation('association', $association))
                <x-sito.evento-riga :post="$post" />
            @empty
                @if ($upcoming->isEmpty() || $term || $currentYear)
                    <x-sito.vuoto>
                        @if ($term || $currentYear)
                            Nessun risultato con questi filtri. <a href="{{ $association->url('eventi') }}" class="link">Togli i filtri</a>.
                        @else
                            Ancora nessun evento o notizia pubblicati.
                        @endif
                    </x-sito.vuoto>
                @endif
            @endforelse
            </div>

            {{ $archive->links('vendor.pagination.sito') }}
        </section>
    </div>
</x-layouts.associazione>
