<x-layouts.portale :schema="[\App\Support\Seo::websiteSchema(), \App\Support\Seo::organizationSchema()]">
    {{-- Apertura: cosa è il sito, per chi, con un dato vero; le foto sono quelle della rete. --}}
    <section data-entrata aria-labelledby="titolo-home" class="contenitore grid items-center gap-10 pt-10 pb-14 sm:pt-16 sm:pb-20 lg:min-h-[calc(100svh-4.75rem)] lg:grid-cols-12 lg:gap-12 lg:py-16">
        <div @class(['lg:col-span-6' => $photos, 'lg:col-span-10' => ! $photos])>
            <h1 id="titolo-home" class="t-h1 lg:text-[5rem]">{{ testo('home.titolo') }}</h1>
            <p data-segue class="t-lead mt-6 max-w-[38ch] text-pretty">{{ testo('home.introduzione', ['associazioni' => $memberLabel]) }}</p>
            <div data-segue class="mt-9 flex flex-col gap-3 sm:flex-row">
                <a href="#volontario" class="pulsante-pieno">{{ testo('home.pulsante_volontario') }}</a>
                <a href="{{ route('associazioni') }}" class="pulsante-bordo">{{ testo('home.pulsante_associazioni') }}</a>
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
                <h2 id="titolo-eventi" class="t-h2">{{ $upcoming->isNotEmpty() ? testo('home.eventi') : testo('home.eventi_senza') }}</h2>
                <a href="{{ route('eventi') }}" class="link inline-flex min-h-11 items-center">{{ testo('home.eventi_link') }}</a>
            </div>

            @php($cards = $upcoming->isNotEmpty() ? $upcoming : $latest)
            @if ($cards->isNotEmpty())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($cards as $post)
                        <x-sito.evento-scheda :post="$post" />
                    @endforeach
                </div>
            @else
                <x-sito.vuoto>{{ testo('home.eventi_vuoto') }}</x-sito.vuoto>
            @endif
        </div>
    </section>

    {{-- Il progetto, in una frase che si accende scorrendo (il momento della pagina). --}}
    <section aria-labelledby="titolo-frase" class="border-t border-linea bg-superficie">
        <div class="contenitore py-20 sm:py-32">
            <h2 id="titolo-frase" class="etichetta mb-8">{{ testo('home.progetto_etichetta') }}</h2>
            <p data-frase class="frase-accesa max-w-[22ch] font-display text-[2.125rem] leading-[1.1] tracking-[-0.03em] text-inchiostro sm:text-[3.25rem] lg:max-w-[24ch] lg:text-[4rem]">
                {{ testo_html('home.progetto_frase', forte: true) }}
            </p>
            <a href="{{ route('progetto') }}" class="link mt-10 inline-flex min-h-11 items-center text-lg">{{ testo('home.progetto_link') }}</a>
        </div>
    </section>

    {{-- Associazioni --}}
    <section id="associazioni" aria-labelledby="titolo-associazioni" class="border-t border-linea">
        <div class="contenitore py-16 sm:py-24">
            <div class="mb-10 grid gap-4 lg:grid-cols-12 lg:items-end">
                <h2 id="titolo-associazioni" class="t-h2 lg:col-span-6">{{ testo('home.associazioni') }}</h2>
                <p class="max-w-[48ch] text-ardesia lg:col-span-6 lg:justify-self-end">{{ testo('home.associazioni_testo') }}</p>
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
                    <a href="{{ route('associazioni') }}" class="pulsante-bordo">{{ testo('home.associazioni_tutte', ['associazioni' => \App\Support\TestiPortale::associazioni($associations->count())]) }}</a>
                @endif
                <p class="text-ardesia">{{ testo_html('home.associazioni_manca') }}</p>
            </div>
        </div>
    </section>

    {{-- Diventa volontario --}}
    <section id="volontario" aria-labelledby="titolo-volontario" class="su-scuro bg-inchiostro text-white">
        <div class="contenitore grid gap-10 py-16 sm:py-24 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-5">
                <h2 id="titolo-volontario" class="t-h2">{{ testo('home.volontario') }}</h2>
                <p class="mt-6 max-w-[40ch] text-lg text-[#D9DDE3]">{{ testo('home.volontario_testo') }}</p>
            </div>
            <div class="lg:col-span-7">
                @include('moduli._volontario-form', ['associations' => $volunteerAssociations, 'selectedAssociationId' => null, 'compact' => true])
            </div>
        </div>
    </section>
</x-layouts.portale>
