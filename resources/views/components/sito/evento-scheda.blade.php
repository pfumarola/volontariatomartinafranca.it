@props(['post', 'showAssociation' => true])
{{-- Scheda di un evento o di una notizia, per le griglie. --}}
@php($date = $post->displayDate())
<article class="scheda group relative flex flex-col overflow-hidden">
    <div class="relative aspect-[16/10] bg-pietra-scura">
        @if ($image = $post->imageUrl())
            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
        @endif
        @if ($date)
            <x-sito.data :date="$date" class="absolute top-4 left-4 rounded-xl bg-white px-3 py-2" />
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-2 p-5">
        @if ($showAssociation)
            <span class="text-[0.8125rem] font-semibold text-blu">{{ $post->association->name }}</span>
        @endif
        <h3 class="font-display text-[1.3125rem] leading-[1.2] font-bold text-balance">
            <a href="{{ $post->url() }}" class="no-underline after:absolute after:inset-0 group-hover:text-rosso">{{ $post->title }}</a>
        </h3>
        @if ($post->isEvent() && $post->event_location)
            <span class="flex items-start gap-1.5 text-sm text-grigio"><x-sito.icona name="luogo" :size="16" class="mt-0.5" />{{ $post->event_location }}</span>
        @elseif (! $post->isEvent())
            <span class="text-sm text-grigio">Notizia</span>
        @endif
    </div>
</article>
