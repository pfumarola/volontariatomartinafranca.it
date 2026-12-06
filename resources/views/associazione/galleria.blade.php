<x-layouts.associazione title="Galleria">
    <x-sito.titolo-pagina title="Galleria" />

    <div class="contenitore flex flex-col gap-16 pb-20 sm:gap-24 sm:pb-28">
        @forelse ($galleries as $gallery)
            <section>
                <div class="mb-6">
                    <h2 class="t-h3">{{ $gallery->title }}</h2>
                    @if ($gallery->taken_on || $gallery->description)
                        <p class="etichetta mt-2">
                            @if ($gallery->taken_on){{ $gallery->taken_on->translatedFormat('j F Y') }}@endif
                            @if ($gallery->taken_on && $gallery->description) · @endif
                            {{ $gallery->description }}
                        </p>
                    @endif
                </div>
                <x-sito.griglia-foto :urls="$gallery->imageUrls()" :group="'album-'.$gallery->id" :caption="$gallery->title" />
            </section>
        @empty
        @endforelse

        @if ($posts->isNotEmpty())
            <section>
                @if ($galleries->isNotEmpty())
                    <h2 class="t-h3 mb-6">Dagli eventi</h2>
                @endif
                <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($posts as $post)
                        @php($post->setRelation('association', $association))
                        @foreach (array_values(array_filter([$post->imageUrl(), ...$post->galleryUrls()])) as $url)
                            <a href="{{ $url }}" data-lightbox="articoli" data-didascalia="{{ $post->title }}" class="zoom relative block aspect-square bg-pietra-scura">
                                <img src="{{ $url }}" alt="{{ $post->title }}" loading="lazy" class="size-full object-cover">
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </section>
        @endif

        @if ($galleries->isEmpty() && $posts->isEmpty())
            <x-sito.vuoto>Ancora nessuna foto pubblicata.</x-sito.vuoto>
        @endif
    </div>

    <x-sito.visore-foto />
</x-layouts.associazione>
