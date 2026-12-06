@php
    $shareUrl = urlencode($post->url());
    $shareText = urlencode($post->title);
@endphp
<x-layouts.associazione
    :title="$post->title"
    :description="$post->summary(160)"
    :image="$post->imageUrl() ?? ($post->galleryUrls()[0] ?? null)"
    :image-alt="$post->title"
    :source="$post"
    type="article"
    :published="$post->published_at"
    :modified="$post->updated_at"
    :schema="[\App\Support\Seo::postSchema($post)]"
    :crumbs="[['Eventi', $association->url('eventi')]]">
    <article class="pb-20 sm:pb-28">
        <header data-entrata class="contenitore pt-8 pb-10 sm:pt-12 sm:pb-12">
            <a href="{{ $association->url('eventi') }}" class="voce mb-8 inline-flex min-h-11 items-center gap-1.5 text-[0.9375rem] font-medium text-ardesia"><x-sito.icona name="freccia-sinistra" :size="18" />Eventi e notizie</a>
            <p class="etichetta mb-4">{{ $post->isEvent() ? 'Evento' : 'Notizia' }}</p>
            <h1 class="t-h1 max-w-[20ch] lg:text-[4rem]">{{ $post->title }}</h1>
            @unless ($post->isEvent())
                <p data-segue class="etichetta mt-5">Pubblicato il <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time></p>
            @endunless
        </header>

        @if ($post->isEvent() && $post->event_starts_at)
            {{-- Quando e dove: il dato più importante, subito visibile sul telefono. --}}
            <div class="contenitore mb-12">
                <dl class="grid gap-6 border-y border-linea py-6 sm:grid-cols-2 sm:py-8 lg:max-w-4xl">
                    <div class="flex gap-4">
                        <x-sito.data :date="$post->event_starts_at" size="lg" class="w-16 shrink-0 rounded-pannello border border-linea bg-superficie px-2 py-2.5" />
                        <div>
                            <dt class="etichetta">Quando</dt>
                            <dd class="mt-1 text-lg font-medium">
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
                            <span class="flex size-16 shrink-0 items-center justify-center rounded-pannello border border-linea bg-superficie text-ardesia"><x-sito.icona name="luogo" :size="26" /></span>
                            <div>
                                <dt class="etichetta">Dove</dt>
                                <dd class="mt-1 text-lg font-medium">{{ $post->event_location }}</dd>
                                @if ($post->event_address)
                                    <dd><a href="https://www.openstreetmap.org/search?query={{ rawurlencode($post->event_address) }}" class="link font-normal" rel="noopener">{{ $post->event_address }}</a></dd>
                                @endif
                            </div>
                        </div>
                    @endif
                </dl>
            </div>
        @endif

        @if ($image = $post->imageUrl())
            <div class="contenitore mb-12">
                <img src="{{ $image }}" alt="{{ $post->title }}" class="max-h-[38rem] w-full rounded-pannello object-cover lg:max-w-5xl">
            </div>
        @endif

        <div class="contenitore">
            <div class="testo text-lg">{{ \App\Support\TestoRicco::render($post->body) }}</div>

            @if ($gallery = $post->galleryUrls())
                <div class="mt-12 lg:max-w-4xl">
                    <h2 class="t-h3 mb-6">Foto</h2>
                    <x-sito.griglia-foto :urls="$gallery" :group="'articolo-'.$post->id" :caption="$post->title" />
                </div>
                <x-sito.visore-foto />
            @endif

            <div class="mt-12 flex flex-wrap items-center gap-2 border-t border-linea pt-6 lg:max-w-4xl">
                <span class="etichetta mr-2">Condividi</span>
                <button type="button" hidden data-condividi="{{ $post->url() }}" class="pulsante-bordo min-h-11 px-4"><x-sito.icona name="condividi" :size="18" />Condividi</button>
                <a href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}" rel="noopener" class="pulsante-bordo min-h-11 px-4"><x-sito.icona name="whatsapp" :size="18" />WhatsApp</a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" rel="noopener" class="pulsante-bordo min-h-11 px-4"><x-sito.icona name="facebook" :size="18" />Facebook</a>
                <a href="mailto:?subject={{ rawurlencode($post->title) }}&amp;body={{ $shareUrl }}" class="pulsante-bordo min-h-11 px-4"><x-sito.icona name="email" :size="18" />Email</a>
            </div>

            @if ($newer || $older)
                <nav aria-label="Altri articoli" class="mt-10 grid gap-3 sm:grid-cols-2 lg:max-w-4xl">
                    @if ($older)
                        <a href="{{ $older->url() }}" rel="prev" class="riquadro-link group flex flex-col gap-1.5 p-5 no-underline sm:p-6">
                            <span class="etichetta flex items-center gap-1.5"><x-sito.icona name="freccia-sinistra" :size="16" />Precedente</span>
                            <span class="t-scheda">{{ $older->title }}</span>
                        </a>
                    @endif
                    @if ($newer)
                        <a href="{{ $newer->url() }}" rel="next" class="riquadro-link group flex flex-col gap-1.5 p-5 no-underline sm:col-start-2 sm:p-6 sm:text-right">
                            <span class="etichetta flex items-center gap-1.5 sm:justify-end">Successivo<x-sito.icona name="freccia-destra" :size="16" /></span>
                            <span class="t-scheda">{{ $newer->title }}</span>
                        </a>
                    @endif
                </nav>
            @endif
        </div>
    </article>
</x-layouts.associazione>
