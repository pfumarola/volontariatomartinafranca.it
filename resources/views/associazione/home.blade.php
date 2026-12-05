@php($area = $association->activity_area?->getLabel())
<x-layouts.associazione>
    <section class="contenitore grid items-stretch gap-8 pt-8 pb-12 sm:pt-14 sm:pb-16 lg:grid-cols-2 lg:gap-10">
        <div class="flex flex-col justify-center">
            @if ($area)
                <p class="occhiello mb-3.5">{{ $area }}</p>
            @endif
            <h1 class="titolo-display text-[2.5rem] leading-none text-balance sm:text-6xl lg:text-[4.25rem]">{{ $association->name }}</h1>
            @if ($association->short_description)
                <p class="mt-5 max-w-[46ch] text-lg text-ardesia">{{ $association->short_description }}</p>
            @endif
            <div class="mt-7 flex flex-wrap gap-3">
                @if ($association->accepts_volunteers)
                    <a href="{{ route('moduli.volontario', ['associazione' => $association->slug]) }}" class="pulsante-rosso">Unisciti a noi</a>
                @endif
                @if (filled(strip_tags((string) $association->about)))
                    <a href="{{ $association->url('chi-siamo') }}" class="pulsante-bordo">Chi siamo</a>
                @else
                    <a href="{{ $association->url('contatti') }}" class="pulsante-bordo">Dove trovarci</a>
                @endif
            </div>
        </div>

        @if ($cover = $association->coverUrl())
            <img src="{{ $cover }}" alt="" class="aspect-[4/3] w-full rounded-[1.375rem] object-cover lg:aspect-auto lg:h-full lg:min-h-[22rem]">
        @else
            {{-- Senza foto: scheda con i recapiti, niente immagini di repertorio. --}}
            <div class="su-scuro flex flex-col justify-between gap-8 rounded-[1.375rem] bg-blu p-6 text-white sm:p-8 lg:min-h-[22rem]">
                <x-sito.logo-associazione :association="$association" size="lg" class="border-0" />
                <x-sito.recapiti :association="$association" />
            </div>
        @endif
    </section>

    @if ($upcoming->isNotEmpty() || $latest->isNotEmpty())
        <section class="border-y border-linea bg-white">
            <div class="contenitore py-12 sm:py-16">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
                    <h2 class="titolo-display text-[1.875rem] sm:text-[2.75rem]">{{ $upcoming->isNotEmpty() ? 'Prossimi eventi' : 'Ultime notizie' }}</h2>
                    <a href="{{ $association->url('eventi') }}" class="flex min-h-11 items-center gap-1.5 font-semibold">Tutti gli eventi <x-sito.icona name="freccia-destra" :size="18" /></a>
                </div>
                <div>
                    @foreach ($upcoming->concat($latest) as $post)
                        @php($post->setRelation('association', $association))
                        <x-sito.evento-riga :post="$post" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($documents->isNotEmpty() || $cover)
        <section class="contenitore grid gap-5 py-12 sm:py-16 lg:grid-cols-[1.2fr_1fr]">
            @if ($documents->isNotEmpty())
                <div class="rounded-[1.25rem] border border-linea bg-white p-6 sm:p-7">
                    <h2 class="mb-3 font-display text-[1.75rem] font-extrabold">Documenti</h2>
                    <x-sito.documenti-elenco :documents="$documents" />
                    <a href="{{ $association->url('documenti') }}" class="mt-4 inline-flex min-h-11 items-center gap-1.5 font-semibold">Tutti i documenti <x-sito.icona name="freccia-destra" :size="18" /></a>
                </div>
            @endif
            @if ($cover)
                <div class="su-scuro flex flex-col gap-4 rounded-[1.25rem] bg-blu p-6 text-white sm:p-7 @if ($documents->isEmpty()) lg:col-span-2 @endif">
                    <h2 class="font-display text-[1.75rem] font-extrabold">Contatti</h2>
                    <x-sito.recapiti :association="$association" />
                </div>
            @endif
        </section>
    @endif
</x-layouts.associazione>
