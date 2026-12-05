@props(['urls', 'group', 'caption' => ''])
<div class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-4">
    @foreach ($urls as $i => $url)
        <a href="{{ $url }}" data-lightbox="{{ $group }}" data-didascalia="{{ $caption }}" class="group relative block aspect-square overflow-hidden rounded-xl bg-pietra-scura sm:rounded-2xl">
            <img src="{{ $url }}" alt="{{ $caption ? $caption.', foto '.($i + 1) : 'Foto '.($i + 1) }}" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
        </a>
    @endforeach
</div>
