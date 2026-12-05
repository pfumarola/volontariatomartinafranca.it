<x-layouts.associazione title="Eventi">
    <x-sito.titolo-pagina title="Eventi e notizie" />

    <div class="contenitore pb-16 sm:pb-20">
        @if ($years->count() > 1 || $term || $archive->total() > config('portale.per_pagina'))
            <form method="get" action="{{ $association->url('eventi') }}" role="search" class="mb-10 grid gap-3 rounded-[1.25rem] border border-linea bg-white p-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end sm:p-5">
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
                <button type="submit" class="pulsante-pieno"><x-sito.icona name="cerca" :size="18" />Filtra</button>
            </form>
        @endif

        @if ($upcoming->isNotEmpty() && $archive->onFirstPage() && ! $currentYear)
            <section class="mb-14">
                <h2 class="titolo-display mb-2 text-[1.75rem] sm:text-4xl">In programma</h2>
                @foreach ($upcoming as $post)
                    @php($post->setRelation('association', $association))
                    <x-sito.evento-riga :post="$post" />
                @endforeach
            </section>
        @endif

        <section>
            @if ($upcoming->isNotEmpty())
                <h2 class="titolo-display mb-2 text-[1.75rem] sm:text-4xl">Archivio</h2>
            @endif
            @forelse ($archive as $post)
                @php($post->setRelation('association', $association))
                <x-sito.evento-riga :post="$post" />
            @empty
                @if ($upcoming->isEmpty() || $term || $currentYear)
                    <x-sito.vuoto>
                        @if ($term || $currentYear)
                            Nessun risultato con questi filtri. <a href="{{ $association->url('eventi') }}" class="font-semibold">Togli i filtri</a>.
                        @else
                            Ancora nessun evento o notizia pubblicati.
                        @endif
                    </x-sito.vuoto>
                @endif
            @endforelse

            {{ $archive->links('vendor.pagination.sito') }}
        </section>
    </div>
</x-layouts.associazione>
