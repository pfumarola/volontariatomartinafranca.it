<x-layouts.portale :title="testo('privacy.link')" :description="testo('privacy.titolo').' del sito '.testo('nome').' · '.testo('luogo').'.'" :source="$page">
    <x-sito.titolo-pagina :title="testo('privacy.titolo')" />

    <div class="contenitore pb-20 sm:pb-28">
        <div class="testo">
            @if ($page && ! \App\Support\TestoRicco::isEmpty($page->body))
            {{ \App\Support\TestoRicco::render($page->body) }}
            @else
            {{-- Testo provvisorio: l'informativa completa arriva dalla migrazione. --}}
            <p>Titolare del trattamento: {{ testo('cav.nome') }} – {{ testo('cav.descrizione') }}.</p>
            <p>I dati inviati con i moduli del sito (nome, email, telefono e messaggio) sono usati solo per rispondere alla richiesta e vengono inoltrati all'associazione scelta e al {{ testo('cav.nome') }}.</p>
            <p>Il sito non usa cookie di profilazione. I caratteri tipografici sono ospitati sul sito stesso e le mappe si aprono solo su richiesta, su OpenStreetMap.</p>
            <p><strong>[Testo completo dell'informativa da riportare dal sito attuale.]</strong></p>
            @endif
        </div>
    </div>
</x-layouts.portale>
