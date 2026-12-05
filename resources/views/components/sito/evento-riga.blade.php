@props(['post', 'showAssociation' => false])
{{-- Riga di elenco: data, titolo, luogo. Tutta la riga è cliccabile. --}}
@php($date = $post->displayDate())
<article class="group relative flex items-start gap-4 border-t border-linea py-5 sm:items-center sm:gap-7">
    <div class="w-14 shrink-0 sm:w-[4.75rem]">
        @if ($date)
            <x-sito.data :date="$date" size="lg" class="w-full" />
        @endif
    </div>
    <div class="flex min-w-0 flex-1 flex-col gap-1">
        @if ($showAssociation)
            <span class="text-[0.8125rem] font-semibold text-blu">{{ $post->association->name }}</span>
        @endif
        <h3 class="font-display text-xl leading-[1.2] font-bold text-balance sm:text-[1.375rem]">
            <a href="{{ $post->url() }}" class="no-underline after:absolute after:inset-0 group-hover:text-rosso">{{ $post->title }}</a>
        </h3>
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-[0.9375rem] text-grigio">
            @if ($post->isEvent())
                @if ($post->event_location)
                    <span class="flex items-start gap-1.5"><x-sito.icona name="luogo" :size="16" class="mt-1" />{{ $post->event_location }}</span>
                @endif
                @if ($post->hasStartTime())
                    <span class="flex items-center gap-1.5"><x-sito.icona name="orologio" :size="16" />ore {{ $post->event_starts_at->format('H:i') }}</span>
                @endif
            @else
                <span>{{ $post->summary(120) }}</span>
            @endif
        </p>
    </div>
    <span class="hidden shrink-0 text-sm font-semibold text-blu sm:block">{{ $post->isEvent() ? 'Evento' : 'Notizia' }}</span>
</article>
