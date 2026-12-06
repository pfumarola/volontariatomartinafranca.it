@php
    $area = $association->activity_area?->getLabel();
    $cover = $association->coverUrl();
    $hasContacts = filled($association->address) || filled($association->phone) || filled($association->email) || filled($association->website);

    // La frase del "momento": l'inizio della presentazione, se è abbastanza lunga.
    $aboutText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', (string) $association->about)))));
    $statement = null;
    if (str_word_count($aboutText) >= 12) {
        $statement = \Illuminate\Support\Str::words($aboutText, 34, '…');
    }
@endphp
<x-layouts.associazione :source="$association" :schema="[\App\Support\Seo::associationSchema($association)]">
    <section data-entrata aria-labelledby="titolo-associazione" @class(['contenitore grid items-center gap-10 pt-10 pb-14 sm:pt-16 sm:pb-20 lg:grid-cols-12 lg:gap-12 lg:py-24', 'lg:min-h-[calc(100svh-7.5rem)]' => $cover])>
        <div @class(['lg:col-span-6' => $cover, 'lg:col-span-7' => ! $cover])>
            @if ($area)
                <p class="etichetta mb-5">{{ $area }}</p>
            @endif
            <h1 id="titolo-associazione" class="t-h1">{{ $association->name }}</h1>
            @if ($association->short_description)
                <p data-segue class="t-lead mt-6 max-w-[44ch]">{{ $association->short_description }}</p>
            @endif
            <div data-segue class="mt-9 flex flex-col gap-3 sm:flex-row">
                @if ($association->accepts_volunteers)
                    <a href="{{ route('moduli.volontario', ['associazione' => $association->slug]) }}" class="pulsante-pieno">Unisciti a noi</a>
                @endif
                @if (filled(strip_tags((string) $association->about)))
                    <a href="{{ $association->url('chi-siamo') }}" class="pulsante-bordo">Chi siamo</a>
                @elseif ($cover || ! $hasContacts)
                    {{-- Senza foto i recapiti sono già accanto al nome. --}}
                    <a href="{{ $association->url('contatti') }}" class="pulsante-bordo">Dove trovarci</a>
                @endif
            </div>
        </div>

        @if ($cover)
            <div data-foto class="overflow-hidden rounded-pannello bg-fondo-scuro lg:col-span-6">
                <img src="{{ $cover }}" alt="{{ $association->name }}" class="aspect-[4/3] w-full object-cover lg:aspect-[4/5] lg:max-h-[40rem]">
            </div>
        @elseif ($hasContacts)
            {{-- Senza foto: i recapiti accanto al nome, niente immagini di repertorio. --}}
            <div data-segue class="lg:col-span-4 lg:col-start-9">
                <h2 class="etichetta mb-2">Dove trovarci</h2>
                <x-sito.recapiti :association="$association" />
            </div>
        @endif
    </section>

    @if ($upcoming->isNotEmpty() || $latest->isNotEmpty())
        <section aria-labelledby="titolo-eventi" class="border-t border-linea">
            <div class="contenitore py-16 sm:py-24">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                    <h2 id="titolo-eventi" class="t-h2">{{ $upcoming->isNotEmpty() ? 'Prossimi eventi' : 'Ultime notizie' }}</h2>
                    <a href="{{ $association->url('eventi') }}" class="link inline-flex min-h-11 items-center">Tutti gli eventi</a>
                </div>
                <div class="righe">
                    @foreach ($upcoming->concat($latest) as $post)
                        @php($post->setRelation('association', $association))
                        <x-sito.evento-riga :post="$post" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($statement)
        {{-- Il momento della pagina: l'inizio della presentazione si accende scorrendo. --}}
        <section aria-labelledby="titolo-frase" class="border-t border-linea bg-superficie">
            <div class="contenitore py-20 sm:py-32">
                <h2 id="titolo-frase" class="etichetta mb-8">Chi siamo</h2>
                <p data-frase class="frase-accesa max-w-[24ch] font-display text-[2rem] leading-[1.12] tracking-[-0.03em] text-inchiostro sm:text-[3rem] lg:text-[3.5rem]">{{ $statement }}</p>
                <a href="{{ $association->url('chi-siamo') }}" class="link mt-10 inline-flex min-h-11 items-center text-lg">Leggi la presentazione</a>
            </div>
        </section>
    @endif

    @if ($documents->isNotEmpty() || $cover)
        <section aria-label="Documenti e contatti" class="border-t border-linea">
            <div class="contenitore grid gap-14 py-16 sm:py-24 lg:grid-cols-12 lg:gap-12">
                @if ($documents->isNotEmpty())
                    <div @class(['lg:col-span-7' => $cover, 'lg:col-span-8' => ! $cover])>
                        <h2 class="t-h2 mb-8">Documenti</h2>
                        <x-sito.documenti-elenco :documents="$documents" />
                        <a href="{{ $association->url('documenti') }}" class="link mt-6 inline-flex min-h-11 items-center">Tutti i documenti</a>
                    </div>
                @endif
                @if ($cover)
                    <div @class(['lg:col-span-4 lg:col-start-9' => $documents->isNotEmpty(), 'lg:col-span-6' => $documents->isEmpty()])>
                        <h2 class="t-h2 mb-8">Contatti</h2>
                        <x-sito.recapiti :association="$association" />
                    </div>
                @endif
            </div>
        </section>
    @endif
</x-layouts.associazione>
