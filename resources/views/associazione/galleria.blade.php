<x-layouts.associazione title="Galleria">
    <x-sito.titolo-pagina title="Galleria" />

    <div class="contenitore flex flex-col gap-14 pb-16 sm:pb-20">
        @forelse ($galleries as $gallery)
            <section>
                <div class="mb-5">
                    <h2 class="font-display text-2xl font-bold sm:text-3xl">{{ $gallery->title }}</h2>
                    @if ($gallery->taken_on || $gallery->description)
                        <p class="mt-1 text-grigio">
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
                    <h2 class="mb-5 font-display text-2xl font-bold sm:text-3xl">Dagli eventi</h2>
                @endif
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-4">
                    @foreach ($posts as $post)
                        @php($post->setRelation('association', $association))
                        @foreach (array_values(array_filter([$post->imageUrl(), ...$post->galleryUrls()])) as $url)
                            <a href="{{ $url }}" data-lightbox="articoli" data-didascalia="{{ $post->title }}" class="group relative block aspect-square overflow-hidden rounded-xl bg-pietra-scura sm:rounded-2xl">
                                <img src="{{ $url }}" alt="{{ $post->title }}" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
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
