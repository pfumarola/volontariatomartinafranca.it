@php
    $shareUrl = urlencode($post->url());
    $shareText = urlencode($post->title);
@endphp
<x-layouts.associazione :title="$post->title" :description="$post->summary(160)" :image="$post->imageUrl()">
    <article class="pb-16 sm:pb-20">
        <header class="contenitore pt-8 pb-8 sm:pt-12">
            <a href="{{ $association->url('eventi') }}" class="mb-6 inline-flex min-h-11 items-center gap-1.5 font-semibold no-underline hover:underline"><x-sito.icona name="freccia-sinistra" :size="18" />Eventi e notizie</a>
            <p class="occhiello mb-3">{{ $post->isEvent() ? 'Evento' : 'Notizia' }}</p>
            <h1 class="titolo-display max-w-[22ch] text-[2.25rem] leading-[1.02] text-balance sm:text-[3.5rem]">{{ $post->title }}</h1>
            @unless ($post->isEvent())
                <p class="mt-4 text-grigio">Pubblicato il <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time></p>
            @endunless
        </header>

        @if ($post->isEvent() && $post->event_starts_at)
            {{-- Quando e dove: il dato più importante, subito visibile sul telefono. --}}
            <div class="contenitore mb-10">
                <dl class="su-scuro grid gap-5 rounded-[1.25rem] bg-blu p-5 text-white sm:grid-cols-2 sm:p-7 lg:max-w-4xl">
                    <div class="flex gap-4">
                        <x-sito.data :date="$post->event_starts_at" size="lg" class="w-16 shrink-0 rounded-xl bg-white px-2 py-2 text-inchiostro" />
                        <div>
                            <dt class="text-sm text-blu-chiaro">Quando</dt>
                            <dd class="font-semibold">
                                <time datetime="{{ $post->event_starts_at->toIso8601String() }}">{{ \Illuminate\Support\Str::ucfirst($post->event_starts_at->translatedFormat('l j F Y')) }}</time>
                                @if ($post->hasStartTime()) <span class="block">ore {{ $post->event_starts_at->format('H:i') }}@if ($post->event_ends_at && $post->event_ends_at->isSameDay($post->event_starts_at)) – {{ $post->event_ends_at->format('H:i') }}@endif</span>@endif
                                @if ($post->event_ends_at && ! $post->event_ends_at->isSameDay($post->event_starts_at))
                                    <span class="block font-normal">fino a {{ $post->event_ends_at->translatedFormat('l j F') }}</span>
                                @endif
                            </dd>
                        </div>
                    </div>
                    @if ($post->event_location || $post->event_address)
                        <div class="flex gap-4">
                            <span class="flex size-16 shrink-0 items-center justify-center rounded-xl bg-white/10"><x-sito.icona name="luogo" :size="26" /></span>
                            <div>
                                <dt class="text-sm text-blu-chiaro">Dove</dt>
                                <dd class="font-semibold">{{ $post->event_location }}</dd>
                                @if ($post->event_address)
                                    <dd><a href="https://www.openstreetmap.org/search?query={{ rawurlencode($post->event_address) }}" class="text-white" rel="noopener">{{ $post->event_address }}</a></dd>
                                @endif
                            </div>
                        </div>
                    @endif
                </dl>
            </div>
        @endif

        @if ($image = $post->imageUrl())
            <div class="contenitore mb-10">
                <img src="{{ $image }}" alt="" class="max-h-[36rem] w-full rounded-[1.25rem] object-cover lg:max-w-4xl">
            </div>
        @endif

        <div class="contenitore">
            <div class="testo text-lg">{{ \App\Support\TestoRicco::render($post->body) }}</div>

            @if ($gallery = $post->galleryUrls())
                <div class="mt-12 lg:max-w-4xl">
                    <h2 class="mb-4 font-display text-2xl font-bold">Foto</h2>
                    <x-sito.griglia-foto :urls="$gallery" :group="'articolo-'.$post->id" :caption="$post->title" />
                </div>
                <x-sito.visore-foto />
            @endif

            <div class="mt-12 flex flex-wrap items-center gap-2 border-t border-linea pt-6 lg:max-w-4xl">
                <span class="mr-2 text-sm font-semibold">Condividi</span>
                <button type="button" hidden data-condividi="{{ $post->url() }}" class="pulsante min-h-11 bg-inchiostro px-4 text-white hover:bg-blu"><x-sito.icona name="condividi" :size="18" />Condividi</button>
                <a href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}" rel="noopener" class="pulsante min-h-11 border border-bordo px-4 hover:border-inchiostro"><x-sito.icona name="whatsapp" :size="18" />WhatsApp</a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" rel="noopener" class="pulsante min-h-11 border border-bordo px-4 hover:border-inchiostro"><x-sito.icona name="facebook" :size="18" />Facebook</a>
                <a href="mailto:?subject={{ rawurlencode($post->title) }}&amp;body={{ $shareUrl }}" class="pulsante min-h-11 border border-bordo px-4 hover:border-inchiostro"><x-sito.icona name="email" :size="18" />Email</a>
            </div>

            @if ($newer || $older)
                <nav aria-label="Altri articoli" class="mt-10 grid gap-3 sm:grid-cols-2 lg:max-w-4xl">
                    @if ($older)
                        <a href="{{ $older->url() }}" rel="prev" class="group flex flex-col gap-1 rounded-2xl border border-linea bg-white p-5 no-underline hover:border-inchiostro">
                            <span class="flex items-center gap-1.5 text-sm text-grigio"><x-sito.icona name="freccia-sinistra" :size="16" />Precedente</span>
                            <span class="font-display text-lg leading-snug font-bold group-hover:text-rosso">{{ $older->title }}</span>
                        </a>
                    @endif
                    @if ($newer)
                        <a href="{{ $newer->url() }}" rel="next" class="group flex flex-col gap-1 rounded-2xl border border-linea bg-white p-5 no-underline hover:border-inchiostro sm:col-start-2 sm:text-right">
                            <span class="flex items-center gap-1.5 text-sm text-grigio sm:justify-end">Successivo<x-sito.icona name="freccia-destra" :size="16" /></span>
                            <span class="font-display text-lg leading-snug font-bold group-hover:text-rosso">{{ $newer->title }}</span>
                        </a>
                    @endif
                </nav>
            @endif
        </div>
    </article>
</x-layouts.associazione>
