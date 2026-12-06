<x-layouts.portale>
    {{-- Apertura: cosa è il sito, per chi, con un dato vero; le foto sono quelle della rete. --}}
    <section data-entrata aria-labelledby="titolo-home" class="contenitore grid items-center gap-10 pt-10 pb-14 sm:pt-16 sm:pb-20 lg:min-h-[calc(100svh-4.75rem)] lg:grid-cols-12 lg:gap-12 lg:py-16">
        <div @class(['lg:col-span-6' => $photos, 'lg:col-span-10' => ! $photos])>
            <h1 id="titolo-home" class="t-h1 lg:text-[5rem]">Il volontariato a Martina Franca</h1>
            <p data-segue class="t-lead mt-6 max-w-[38ch] text-pretty">{{ $memberCount }} associazioni in rete: chi sono, cosa organizzano e come dare una mano, anche solo per qualche ora.</p>
            <div data-segue class="mt-9 flex flex-col gap-3 sm:flex-row">
                <a href="#volontario" class="pulsante-pieno">Diventa volontario</a>
                <a href="{{ route('associazioni') }}" class="pulsante-bordo">Trova un'associazione</a>
            </div>
        </div>

        @if ($photos)
            <div data-foto @class([
                'grid gap-2 lg:col-span-6',
                'sm:grid-cols-[1.35fr_1fr] sm:grid-rows-2' => count($photos) === 3,
                'sm:grid-cols-2' => count($photos) === 2,
            ])>
                @foreach ($photos as $i => $photo)
                    <div @class([
                        'overflow-hidden rounded-pannello bg-fondo-scuro',
                        'aspect-[4/3] sm:row-span-2 sm:aspect-auto sm:min-h-[26rem] lg:min-h-[34rem]' => $i === 0 && count($photos) === 3,
                        'aspect-[4/3] lg:aspect-[3/4]' => count($photos) === 2,
                        'aspect-[3/2] lg:aspect-[16/9]' => count($photos) === 1,
                        'hidden aspect-[4/3] sm:block sm:aspect-auto' => $i > 0 && count($photos) === 3,
                        'hidden sm:block' => $i > 0 && count($photos) === 2,
                    ])>
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" @if ($i > 0) loading="lazy" @endif class="size-full object-cover">
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Eventi --}}
    <section id="eventi" aria-labelledby="titolo-eventi" class="border-t border-linea">
        <div class="contenitore py-16 sm:py-24">
            <div class="mb-10 flex flex-wrap items-end justify-between gap-x-6 gap-y-3 sm:mb-12">
                <h2 id="titolo-eventi" class="t-h2">{{ $upcoming->isNotEmpty() ? 'Prossimi eventi' : 'Dalla rete' }}</h2>
                <a href="{{ route('eventi') }}" class="link inline-flex min-h-11 items-center">Tutti gli eventi</a>
            </div>

            @php($cards = $upcoming->isNotEmpty() ? $upcoming : $latest)
            @if ($cards->isNotEmpty())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($cards as $post)
                        <x-sito.evento-scheda :post="$post" />
                    @endforeach
                </div>
            @else
                <x-sito.vuoto>Al momento non ci sono eventi in programma.</x-sito.vuoto>
            @endif
        </div>
    </section>

    {{-- Il progetto, in una frase che si accende scorrendo (il momento della pagina). --}}
    <section aria-labelledby="titolo-frase" class="border-t border-linea bg-superficie">
        <div class="contenitore py-20 sm:py-32">
            <h2 id="titolo-frase" class="etichetta mb-8">Il progetto</h2>
            <p data-frase class="frase-accesa max-w-[22ch] font-display text-[2.125rem] leading-[1.1] tracking-[-0.03em] text-inchiostro sm:text-[3.25rem] lg:max-w-[24ch] lg:text-[4rem]">
                Dal 2018 le associazioni del Coordinamento hanno un sito <span data-forte>comune</span>: ognuna racconta cosa fa, e chi vuole dare una mano sa a chi rivolgersi.
            </p>
            <a href="{{ route('progetto') }}" class="link mt-10 inline-flex min-h-11 items-center text-lg">Come è nato il progetto</a>
        </div>
    </section>

    {{-- Associazioni --}}
    <section id="associazioni" aria-labelledby="titolo-associazioni" class="border-t border-linea">
        <div class="contenitore py-16 sm:py-24">
            <div class="mb-10 grid gap-4 lg:grid-cols-12 lg:items-end">
                <h2 id="titolo-associazioni" class="t-h2 lg:col-span-6">Le associazioni</h2>
                <p class="max-w-[48ch] text-ardesia lg:col-span-6 lg:justify-self-end">Ognuna ha il suo spazio sul sito: chi è, cosa fa, i suoi eventi e i documenti.</p>
            </div>

            @if (count($areas) > 1)
                <x-sito.filtro-ambiti :areas="$areas" class="mb-8" />
            @endif

            <div class="grid sm:grid-cols-2 sm:gap-x-8 lg:grid-cols-3">
                @foreach ($associations->take(12) as $item)
                    <x-sito.associazione-scheda :association="$item" />
                @endforeach
            </div>

            <div class="mt-10 flex flex-col gap-4 border-t border-linea pt-8 sm:flex-row sm:items-center sm:justify-between">
                @if ($associations->count() > 12)
                    <a href="{{ route('associazioni') }}" class="pulsante-bordo">Vedi tutte le {{ $associations->count() }} associazioni</a>
                @endif
                <p class="text-ardesia">La tua associazione non c'è? <a href="{{ route('moduli.iscrizione-associazione') }}" class="link">Iscrivila alla rete</a></p>
            </div>
        </div>
    </section>

    {{-- Diventa volontario --}}
    <section id="volontario" aria-labelledby="titolo-volontario" class="su-scuro bg-inchiostro text-white">
        <div class="contenitore grid gap-10 py-16 sm:py-24 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-5">
                <h2 id="titolo-volontario" class="t-h2">Offri qualche ora a un'associazione</h2>
                <p class="mt-6 max-w-[40ch] text-lg text-[#D9DDE3]">Lascia nome e recapiti e, se vuoi, scegli l'associazione: ti ricontatta lei. Se non sai quale, ti aiuta il {{ config('portale.cav.nome') }}.</p>
            </div>
            <div class="lg:col-span-7">
                @include('moduli._volontario-form', ['associations' => $volunteerAssociations, 'selectedAssociationId' => null, 'compact' => true])
            </div>
        </div>
    </section>
</x-layouts.portale>
