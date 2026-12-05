{{--
    Il testo originale arriva dalla migrazione (tabella portal_pages);
    finché manca si mostra il riassunto provvisorio.
--}}
<x-layouts.portale title="Il progetto" description="Perché è nato il sito comune delle associazioni di volontariato di Martina Franca.">
    <x-sito.titolo-pagina title="Una casa comune, anche online" eyebrow="Il progetto" />

    <div class="contenitore grid gap-12 pb-16 sm:pb-20 lg:grid-cols-[1.4fr_1fr]">
        <div class="testo text-lg">
            @if ($page && ! \App\Support\TestoRicco::isEmpty($page->body))
            {{ \App\Support\TestoRicco::render($page->body) }}
            @else
            <p>Il Centro Servizi per il Volontariato di Taranto promuove il volontariato secondo la legge 266/91 e il Codice del Terzo settore (D. Lgs. 117/2017), sostenendo le iniziative che nascono dalle organizzazioni del territorio e dal loro lavoro in rete.</p>
            <p>Da qui, nel 2018, l'idea di un sito comune per le associazioni aderenti al Coordinamento Associazioni di Volontariato di Martina Franca: un modo per mostrare il lavoro di rete che si fa ogni giorno in città.</p>
            <p>Il modello è quello della Casa del Volontariato: uno spazio condiviso che rafforza l'identità di ogni associazione senza sostituirla. Il sito non prende il posto dei siti delle singole associazioni, ma ne aumenta la visibilità e dà uno spazio online anche a chi non ne ha uno.</p>
            <p>L'obiettivo è far conoscere le attività dei volontari e avvicinare nuovi cittadini al volontariato.</p>
            <blockquote>Ad maiora semper.</blockquote>
            @endif
        </div>

        <aside class="flex flex-col gap-3 self-start">
            <div class="su-scuro rounded-[1.25rem] bg-blu p-6 text-white">
                <p class="titolo-display text-[3.5rem] leading-none">{{ $memberCount }}</p>
                <p class="mt-2">associazioni nella rete</p>
            </div>
            <a href="{{ route('associazioni') }}" class="pulsante-bordo">Conosci le associazioni</a>
            <a href="{{ route('moduli.volontario') }}" class="pulsante-rosso">Diventa volontario</a>
        </aside>
    </div>
</x-layouts.portale>
