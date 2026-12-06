@if ($association)
    @include('associazione.contatti')
@else
    @php($cav = config('portale.cav'))
    <x-layouts.portale title="Contatti">
        <x-sito.titolo-pagina title="Contatti">
            Per informazioni sulla rete, sul sito o sul volontariato in città scrivi al {{ $cav['nome'] }}.
        </x-sito.titolo-pagina>

        <div class="contenitore grid gap-14 pb-20 sm:pb-28 lg:grid-cols-12 lg:gap-12">
            <aside class="flex flex-col gap-10 self-start lg:col-span-4">
                <div>
                    <h2 class="t-h3">{{ $cav['nome'] }}</h2>
                    <p class="mt-1 text-ardesia">{{ $cav['descrizione'] }}</p>
                    <ul class="righe mt-5 text-[1.0625rem]">
                        @if ($cav['sede'] || $cav['indirizzo'])
                            <li class="flex gap-3 py-3.5"><x-sito.icona name="luogo" class="mt-0.5 text-grigio" />{{ collect([$cav['sede'], $cav['indirizzo']])->filter()->join(', ') }}</li>
                        @endif
                        @if ($cav['telefono'])
                            <li class="flex gap-3 py-3.5"><x-sito.icona name="telefono" class="mt-0.5 text-grigio" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $cav['telefono']) }}" class="link">{{ $cav['telefono'] }}</a></li>
                        @endif
                        @if ($cav['email'])
                            <li class="flex gap-3 py-3.5"><x-sito.icona name="email" class="mt-0.5 text-grigio" /><a href="mailto:{{ $cav['email'] }}" class="link break-all">{{ $cav['email'] }}</a></li>
                        @endif
                    </ul>
                </div>
                <div>
                    <h2 class="t-h3">{{ config('portale.csv.nome') }}</h2>
                    <p class="mt-1 text-ardesia">{{ config('portale.csv.descrizione') }}, sostiene il progetto.</p>
                    @if (config('portale.csv.sito'))
                        <a href="{{ config('portale.csv.sito') }}" class="link mt-2 inline-flex min-h-11 items-center" rel="noopener">Sito del CSV</a>
                    @endif
                </div>
            </aside>

            <div class="lg:col-span-7 lg:col-start-6">
                <x-sito.esito class="mb-6" />
                <form method="post" action="{{ route('moduli.contatto.invia') }}" novalidate class="riquadro grid gap-5 p-5 sm:grid-cols-2 sm:p-8">
                    @include('moduli._campi-comuni', ['phoneRequired' => false])
                    <x-sito.campo name="subject" label="Oggetto" maxlength="255" />
                    <x-sito.campo name="message" type="textarea" label="Messaggio" required :rows="6" maxlength="5000" full />
                    @include('moduli._consenso', ['submit' => 'Invia il messaggio'])
                </form>
            </div>
        </div>
    </x-layouts.portale>
@endif
