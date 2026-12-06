@props(['title', 'eyebrow' => null])
<div data-entrata class="contenitore pt-12 pb-10 sm:pt-20 sm:pb-14">
    @if ($eyebrow)
        <p class="etichetta mb-4">{{ $eyebrow }}</p>
    @endif
    <h1 class="t-h1 max-w-[18ch]">{{ $title }}</h1>
    @if ($slot->isNotEmpty())
        <div data-segue class="t-lead mt-6 max-w-[56ch]">{{ $slot }}</div>
    @endif
</div>
