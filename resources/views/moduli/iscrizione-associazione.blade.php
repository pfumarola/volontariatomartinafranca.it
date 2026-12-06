<x-layouts.portale :title="testo('iscrizione.titolo')">
    <x-sito.titolo-pagina :title="testo('iscrizione.titolo')">
        {{ testo('iscrizione.introduzione') }}
    </x-sito.titolo-pagina>

    <div class="contenitore pb-20 sm:pb-28">
        <div class="max-w-3xl">
            <x-sito.esito class="mb-6" />
            <form method="post" action="{{ route('moduli.iscrizione-associazione.invia') }}" novalidate class="riquadro grid gap-5 p-5 sm:grid-cols-2 sm:p-8">
                @include('moduli._campi-comuni')
                <x-sito.campo name="association_name" label="Nome dell'associazione" required maxlength="255" />
                <x-sito.campo name="message" type="textarea" label="Messaggio" :rows="5" maxlength="5000" full
                    help="Di cosa vi occupate, da quanto tempo, come vi si può trovare." />
                @include('moduli._consenso')
            </form>
        </div>
    </div>
</x-layouts.portale>
