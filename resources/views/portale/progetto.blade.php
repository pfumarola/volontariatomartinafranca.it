{{--
    Il testo arriva dalla migrazione o dal pannello (tabella portal_pages);
    finché manca si mostra il riassunto provvisorio. Titoli e pulsanti
    sono in Testi del portale.
--}}
<x-layouts.portale :title="testo('progetto.etichetta')" :description="testo('progetto.descrizione')" :source="$page">
    <x-sito.titolo-pagina :title="testo('progetto.titolo')" :eyebrow="testo('progetto.etichetta')" />

    <div class="contenitore grid gap-14 pb-20 sm:pb-28 lg:grid-cols-12 lg:gap-12">
        <div class="testo text-lg lg:col-span-7">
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

        <aside class="flex flex-col gap-3 self-start border-t border-inchiostro pt-6 lg:col-span-4 lg:col-start-9">
            <p class="t-h3">{{ testo('progetto.riquadro', ['associazioni' => \App\Support\TestiPortale::associazioni($memberCount)]) }}</p>
            <div class="mt-4 flex flex-col gap-3">
                <a href="{{ route('moduli.volontario') }}" class="pulsante-pieno">{{ testo('progetto.pulsante_volontario') }}</a>
                <a href="{{ route('associazioni') }}" class="pulsante-bordo">{{ testo('progetto.pulsante_associazioni') }}</a>
            </div>
        </aside>
    </div>
</x-layouts.portale>
