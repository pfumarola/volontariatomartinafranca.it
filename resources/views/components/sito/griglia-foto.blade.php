@props(['urls', 'group', 'caption' => ''])
<div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3 lg:grid-cols-4">
    @foreach ($urls as $i => $url)
        <a href="{{ $url }}" data-lightbox="{{ $group }}" data-didascalia="{{ $caption }}" class="zoom relative block aspect-square bg-pietra-scura">
            <img src="{{ $url }}" alt="{{ $caption ? $caption.', foto '.($i + 1) : 'Foto '.($i + 1) }}" loading="lazy" class="size-full object-cover">
        </a>
    @endforeach
</div>
