<x-layouts.portale title="Le associazioni" description="Le associazioni di volontariato della rete di Martina Franca, divise per ambito.">
    <x-sito.titolo-pagina title="Le associazioni">
        {{ $total }} {{ $total === 1 ? 'associazione' : 'associazioni' }} con un proprio spazio sul sito. Scegli un ambito per restringere l'elenco.
    </x-sito.titolo-pagina>

    <div class="contenitore pb-20 sm:pb-28">
        @if (count($areas) > 1)
            <x-sito.filtro-ambiti :areas="$areas" :current="$currentArea" class="mb-10" />
        @endif

        @if ($associations->isNotEmpty())
            @if ($currentArea)
                <h2 class="t-h3 mb-6">{{ $currentArea->getLabel() }} <span class="font-sans text-base text-grigio">· {{ $associations->count() }}</span></h2>
            @endif
            <div class="grid sm:grid-cols-2 sm:gap-x-8 lg:grid-cols-3">
                @foreach ($associations as $item)
                    <x-sito.associazione-scheda :association="$item" />
                @endforeach
            </div>
        @else
            <x-sito.vuoto>Nessuna associazione in questo ambito, per ora. <a href="{{ route('associazioni') }}" class="link">Vedi tutte</a>.</x-sito.vuoto>
        @endif

        <aside class="mt-16 grid gap-6 border-t border-inchiostro pt-10 sm:mt-24 lg:grid-cols-12 lg:items-end">
            <p class="t-h3 lg:col-span-7">La tua associazione opera a Martina Franca e non è in elenco?</p>
            <div class="lg:col-span-4 lg:col-start-9 lg:justify-self-end">
                <a href="{{ route('moduli.iscrizione-associazione') }}" class="pulsante-pieno w-full sm:w-auto">Iscrivi la tua associazione</a>
            </div>
        </aside>
    </div>
</x-layouts.portale>
