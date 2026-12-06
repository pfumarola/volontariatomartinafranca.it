<x-layouts.portale :title="testo('associazioni.titolo')" :description="testo('associazioni.descrizione')">
    <x-sito.titolo-pagina :title="testo('associazioni.titolo')">
        {{ testo('associazioni.introduzione', ['associazioni' => \App\Support\TestiPortale::associazioni($total)]) }}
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
            <x-sito.vuoto>{{ testo_html('associazioni.vuoto') }}</x-sito.vuoto>
        @endif

        <aside class="mt-16 grid gap-6 border-t border-inchiostro pt-10 sm:mt-24 lg:grid-cols-12 lg:items-end">
            <p class="t-h3 lg:col-span-7">{{ testo('associazioni.invito') }}</p>
            <div class="lg:col-span-4 lg:col-start-9 lg:justify-self-end">
                <a href="{{ route('moduli.iscrizione-associazione') }}" class="pulsante-pieno w-full sm:w-auto">{{ testo('associazioni.invito_pulsante') }}</a>
            </div>
        </aside>
    </div>
</x-layouts.portale>
