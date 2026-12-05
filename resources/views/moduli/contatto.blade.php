@if ($association)
    @include('associazione.contatti')
@else
    @php($cav = config('portale.cav'))
    <x-layouts.portale title="Contatti">
        <x-sito.titolo-pagina title="Contatti" eyebrow="{{ $cav['nome'] }}">
            Per informazioni sulla rete, sul sito o sul volontariato in città scrivici: ti risponderemo al più presto.
        </x-sito.titolo-pagina>

        <div class="contenitore grid gap-8 pb-16 sm:pb-20 lg:grid-cols-[1fr_1.4fr]">
            <aside class="flex flex-col gap-3 self-start">
                <div class="su-scuro rounded-[1.25rem] bg-blu p-6 text-white">
                    <h2 class="font-display text-2xl font-extrabold">{{ $cav['nome'] }}</h2>
                    <p class="mt-1 text-blu-chiaro">{{ $cav['descrizione'] }}</p>
                    <ul class="mt-5 space-y-3">
                        @if ($cav['sede'] || $cav['indirizzo'])
                            <li class="flex gap-3"><x-sito.icona name="luogo" class="mt-0.5" />{{ collect([$cav['sede'], $cav['indirizzo']])->filter()->join(', ') }}</li>
                        @endif
                        @if ($cav['telefono'])
                            <li class="flex gap-3"><x-sito.icona name="telefono" class="mt-0.5" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $cav['telefono']) }}" class="text-white">{{ $cav['telefono'] }}</a></li>
                        @endif
                        @if ($cav['email'])
                            <li class="flex gap-3"><x-sito.icona name="email" class="mt-0.5" /><a href="mailto:{{ $cav['email'] }}" class="break-all text-white">{{ $cav['email'] }}</a></li>
                        @endif
                    </ul>
                </div>
                <div class="rounded-[1.25rem] border border-linea bg-white p-6">
                    <h2 class="font-display text-xl font-bold">{{ config('portale.csv.nome') }}</h2>
                    <p class="mt-1 text-ardesia">{{ config('portale.csv.descrizione') }}, sostiene il progetto.</p>
                    @if (config('portale.csv.sito'))
                        <a href="{{ config('portale.csv.sito') }}" class="mt-3 inline-flex min-h-11 items-center gap-2 font-semibold" rel="noopener"><x-sito.icona name="sito" :size="18" />Sito del CSV</a>
                    @endif
                </div>
            </aside>

            <div>
                <x-sito.esito class="mb-6" />
                <form method="post" action="{{ route('moduli.contatto.invia') }}" novalidate class="grid gap-4 rounded-[1.25rem] border border-linea bg-white p-5 sm:grid-cols-2 sm:p-7">
                    @include('moduli._campi-comuni', ['phoneRequired' => false])
                    <x-sito.campo name="subject" label="Oggetto" maxlength="255" />
                    <x-sito.campo name="message" type="textarea" label="Messaggio" required :rows="6" maxlength="5000" full />
                    @include('moduli._consenso', ['submit' => 'Invia il messaggio'])
                </form>
            </div>
        </div>
    </x-layouts.portale>
@endif
