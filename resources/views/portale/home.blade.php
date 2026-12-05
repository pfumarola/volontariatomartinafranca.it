<x-layouts.portale>
    {{-- Apertura --}}
    <section class="contenitore grid items-center gap-10 pt-10 pb-14 sm:pt-16 lg:grid-cols-[1.1fr_1fr] lg:gap-12 lg:pb-20">
        <div>
            <p class="occhiello mb-4">Rete del volontariato · {{ config('portale.cav.nome') }}</p>
            <h1 class="titolo-display text-[2.75rem] leading-[0.98] text-balance sm:text-6xl lg:text-[5.25rem]">Le associazioni di Martina Franca, in un solo posto.</h1>
            <p class="mt-6 max-w-[34ch] text-[1.1875rem] text-ardesia">Scopri chi fa cosa in città, segui gli eventi della rete e scegli dove mettere a disposizione il tuo tempo.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="#volontario" class="pulsante-pieno">Voglio fare volontariato</a>
                <a href="{{ route('associazioni') }}" class="pulsante-bordo">Trova un'associazione</a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            @if ($next = $upcoming->first())
                <a href="{{ $next->url() }}" class="group col-span-2 flex flex-col justify-between gap-6 rounded-[1.25rem] border border-linea bg-white p-5 no-underline sm:col-span-1 sm:row-span-2 sm:p-6">
                    <span class="text-sm font-semibold text-rosso">Il prossimo appuntamento</span>
                    <span class="flex flex-col gap-3">
                        <x-sito.data :date="$next->event_starts_at" size="lg" class="items-start! text-left" />
                        <span class="font-display text-2xl leading-tight font-bold text-balance group-hover:text-rosso">{{ $next->title }}</span>
                        <span class="text-sm text-grigio">{{ $next->association->name }}@if ($next->event_location) · {{ $next->event_location }}@endif</span>
                    </span>
                </a>
            @else
                <a href="{{ route('eventi') }}" class="group col-span-2 flex flex-col justify-between gap-6 rounded-[1.25rem] border border-linea bg-white p-5 no-underline sm:col-span-1 sm:row-span-2 sm:p-6">
                    <span class="text-sm font-semibold text-rosso">Eventi della rete</span>
                    <span class="font-display text-2xl leading-tight font-bold text-balance group-hover:text-rosso">Incontri, raccolte, giornate in piazza: tutto quello che organizzano le associazioni.</span>
                </a>
            @endif

            <div class="su-scuro flex min-h-44 flex-col justify-between gap-4 rounded-[1.25rem] bg-blu p-5 text-white sm:min-h-52">
                <span class="titolo-display text-[3.5rem] leading-none">{{ $memberCount }}</span>
                <span class="text-[0.9375rem]">associazioni nella rete, dal soccorso alla cultura</span>
            </div>

            <a href="{{ route('moduli.iscrizione-associazione') }}" class="group flex min-h-44 flex-col justify-between gap-4 rounded-[1.25rem] bg-sabbia p-5 no-underline sm:min-h-52">
                <x-sito.icona name="freccia-destra" :size="28" class="transition-transform group-hover:translate-x-1" />
                <span class="font-display text-lg leading-tight font-bold">La tua associazione non c'è? Entra nella rete</span>
            </a>
        </div>
    </section>

    {{-- Eventi --}}
    <section id="eventi" class="border-y border-linea bg-white">
        <div class="contenitore py-14 sm:py-[4.5rem]">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <h2 class="titolo-display text-[2rem] sm:text-5xl">{{ $upcoming->isNotEmpty() ? 'Prossimi eventi' : 'Dalla rete' }}</h2>
                <a href="{{ route('eventi') }}" class="flex min-h-11 items-center gap-1.5 font-semibold">Tutti gli eventi <x-sito.icona name="freccia-destra" :size="18" /></a>
            </div>

            @php($cards = $upcoming->isNotEmpty() ? $upcoming : $latest)
            @if ($cards->isNotEmpty())
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($cards as $post)
                        <x-sito.evento-scheda :post="$post" />
                    @endforeach
                </div>
            @else
                <x-sito.vuoto>Al momento non ci sono eventi in programma. Torna a trovarci presto.</x-sito.vuoto>
            @endif
        </div>
    </section>

    {{-- Associazioni --}}
    <section id="associazioni" class="contenitore py-14 sm:py-[4.5rem]">
        <h2 class="titolo-display text-[2rem] sm:text-5xl">Le associazioni</h2>
        <p class="mt-3 mb-7 max-w-[60ch] text-ardesia">Ogni associazione cura il proprio spazio: chi è, cosa fa, i suoi eventi e i documenti.</p>

        @if (count($areas) > 1)
            <x-sito.filtro-ambiti :areas="$areas" class="mb-7" />
        @endif

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($associations->take(12) as $item)
                <x-sito.associazione-scheda :association="$item" />
            @endforeach
        </div>

        @if ($associations->count() > 12)
            <a href="{{ route('associazioni') }}" class="pulsante-bordo mt-7">Vedi tutte le {{ $associations->count() }} associazioni</a>
        @endif
    </section>

    {{-- Diventa volontario --}}
    <section id="volontario" class="su-scuro bg-rosso text-white">
        <div class="contenitore grid gap-10 py-14 sm:py-[4.5rem] lg:grid-cols-[1fr_1.15fr] lg:gap-12">
            <div>
                <h2 class="titolo-display text-[2.25rem] leading-[1.02] text-balance sm:text-[3.5rem]">Hai qualche ora libera? C'è chi la aspetta.</h2>
                <p class="mt-5 max-w-[38ch] text-lg">Scegli un'associazione e lascia i tuoi recapiti: ti richiameranno loro per conoscerti.</p>
            </div>
            @include('moduli._volontario-form', ['associations' => $volunteerAssociations, 'selectedAssociationId' => null, 'compact' => true])
        </div>
    </section>
</x-layouts.portale>
