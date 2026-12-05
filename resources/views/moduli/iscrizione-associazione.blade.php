<x-layouts.portale title="Iscrivi la tua associazione">
    <x-sito.titolo-pagina title="Iscrivi la tua associazione" eyebrow="Entra nella rete">
        La tua associazione opera a Martina Franca e vuole far parte della rete? Compila il modulo: il {{ config('portale.cav.nome') }} ti ricontatterà per attivare il vostro spazio sul sito.
    </x-sito.titolo-pagina>

    <div class="contenitore pb-16 sm:pb-20">
        <div class="max-w-3xl">
            <x-sito.esito class="mb-6" />
            <form method="post" action="{{ route('moduli.iscrizione-associazione.invia') }}" novalidate class="grid gap-4 rounded-[1.25rem] border border-linea bg-white p-5 sm:grid-cols-2 sm:p-7">
                @include('moduli._campi-comuni')
                <x-sito.campo name="association_name" label="Nome dell'associazione" required maxlength="255" />
                <x-sito.campo name="message" type="textarea" label="Messaggio" :rows="5" maxlength="5000" full
                    help="Di cosa vi occupate, da quanto tempo, come vi si può trovare." />
                @include('moduli._consenso')
            </form>
        </div>
    </div>
</x-layouts.portale>
