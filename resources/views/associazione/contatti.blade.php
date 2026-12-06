{{-- Contatti del mini sito: recapiti, mappa (al clic) e modulo. --}}
<x-layouts.associazione title="Contatti">
    <x-sito.titolo-pagina title="Contatti">
        Scrivi a {{ $association->name }}: il messaggio arriva all'associazione e, per conoscenza, al {{ config('portale.cav.nome') }}.
    </x-sito.titolo-pagina>

    <div class="contenitore grid gap-12 pb-20 sm:pb-28 lg:grid-cols-12">
        <aside class="flex flex-col gap-6 self-start lg:col-span-4">
            <div>
                <h2 class="t-h3 mb-4">{{ $association->name }}</h2>
                <x-sito.recapiti :association="$association" />
            </div>
            @if ($map = $association->mapUrl())
                {{-- Nessuna mappa incorporata (cookie di terze parti): si apre su richiesta. --}}
                <a href="{{ $map }}" rel="noopener" class="pulsante-bordo self-start"><x-sito.icona name="luogo" :size="18" />Apri la mappa</a>
            @endif
        </aside>

        <div class="lg:col-span-7 lg:col-start-6">
            <h2 class="sr-only">Contatta {{ $association->name }}</h2>
            <x-sito.esito class="mb-6" />
            <form method="post" action="{{ route('associazione.contatti.invia', $association) }}" novalidate class="riquadro grid gap-5 p-5 sm:grid-cols-2 sm:p-8">
                @include('moduli._campi-comuni', ['phoneRequired' => false])
                <x-sito.campo name="subject" label="Oggetto" maxlength="255" />
                <x-sito.campo name="message" type="textarea" label="Messaggio" required :rows="6" maxlength="5000" full />
                @include('moduli._consenso', ['submit' => 'Invia il messaggio'])
            </form>
        </div>
    </div>
</x-layouts.associazione>
