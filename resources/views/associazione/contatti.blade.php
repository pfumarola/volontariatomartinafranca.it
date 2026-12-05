{{-- Contatti del mini sito: recapiti, mappa (al clic) e modulo. --}}
<x-layouts.associazione title="Contatti">
    <x-sito.titolo-pagina title="Contatti">
        Scrivi a {{ $association->name }}: il messaggio arriva all'associazione e, per conoscenza, al {{ config('portale.cav.nome') }}.
    </x-sito.titolo-pagina>

    <div class="contenitore grid gap-8 pb-16 sm:pb-20 lg:grid-cols-[1fr_1.4fr]">
        <aside class="flex flex-col gap-3 self-start">
            <div class="su-scuro rounded-[1.25rem] bg-blu p-6 text-white sm:p-7">
                <h2 class="mb-4 font-display text-2xl font-extrabold">{{ $association->name }}</h2>
                <x-sito.recapiti :association="$association" />
            </div>
            @if ($map = $association->mapUrl())
                {{-- Nessuna mappa incorporata (cookie di terze parti): si apre su richiesta. --}}
                <a href="{{ $map }}" rel="noopener" class="pulsante-bordo"><x-sito.icona name="luogo" :size="18" />Apri la mappa</a>
            @endif
        </aside>

        <div>
            <h2 class="sr-only">Contatta {{ $association->name }}</h2>
            <x-sito.esito class="mb-6" />
            <form method="post" action="{{ route('associazione.contatti.invia', $association) }}" novalidate class="grid gap-4 rounded-[1.25rem] border border-linea bg-white p-5 sm:grid-cols-2 sm:p-7">
                @include('moduli._campi-comuni', ['phoneRequired' => false])
                <x-sito.campo name="subject" label="Oggetto" maxlength="255" />
                <x-sito.campo name="message" type="textarea" label="Messaggio" required :rows="6" maxlength="5000" full />
                @include('moduli._consenso', ['submit' => 'Invia il messaggio'])
            </form>
        </div>
    </div>
</x-layouts.associazione>
