<x-layouts.portale title="Le associazioni" description="Le associazioni di volontariato della rete di Martina Franca, divise per ambito.">
    <x-sito.titolo-pagina title="Le associazioni" eyebrow="La rete">
        {{ $total }} {{ $total === 1 ? 'associazione' : 'associazioni' }} con un proprio spazio sul sito. Scegli un ambito per restringere l'elenco.
    </x-sito.titolo-pagina>

    <div class="contenitore pb-16 sm:pb-20">
        @if (count($areas) > 1)
            <x-sito.filtro-ambiti :areas="$areas" :current="$currentArea" class="mb-8" />
        @endif

        @if ($associations->isNotEmpty())
            @if ($currentArea)
                <h2 class="mb-4 font-display text-xl font-bold">{{ $currentArea->getLabel() }} <span class="font-sans text-base font-normal text-grigio">· {{ $associations->count() }}</span></h2>
            @endif
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($associations as $item)
                    <x-sito.associazione-scheda :association="$item" />
                @endforeach
            </div>
        @else
            <x-sito.vuoto>Nessuna associazione in questo ambito, per ora. <a href="{{ route('associazioni') }}" class="font-semibold">Vedi tutte</a>.</x-sito.vuoto>
        @endif

        <aside class="mt-14 flex flex-col gap-4 rounded-[1.25rem] bg-blu p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8 su-scuro">
            <p class="max-w-[46ch] font-display text-xl leading-snug font-bold">La tua associazione opera a Martina Franca e non è in elenco?</p>
            <a href="{{ route('moduli.iscrizione-associazione') }}" class="pulsante bg-white text-inchiostro hover:bg-pietra">Iscrivi la tua associazione</a>
        </aside>
    </div>
</x-layouts.portale>
