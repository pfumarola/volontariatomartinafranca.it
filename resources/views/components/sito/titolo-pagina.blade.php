@props(['title', 'eyebrow' => null])
<div class="contenitore pt-10 pb-8 sm:pt-14 sm:pb-10">
    @if ($eyebrow)
        <p class="occhiello mb-3">{{ $eyebrow }}</p>
    @endif
    <h1 class="titolo-display text-[2.5rem] leading-none text-balance sm:text-6xl">{{ $title }}</h1>
    @if ($slot->isNotEmpty())
        <div class="mt-5 max-w-[60ch] text-lg text-ardesia">{{ $slot }}</div>
    @endif
</div>
