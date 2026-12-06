@props(['post', 'showAssociation' => true])
{{-- Scheda di un evento o di una notizia, per le griglie. Tutta la scheda è cliccabile. --}}
@php($date = $post->displayDate())
<article class="riquadro-link group flex flex-col overflow-hidden">
    <div class="zoom relative aspect-[3/2] bg-pietra-scura">
        @if ($image = $post->imageUrl())
            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
        @else
            <span class="absolute inset-0 flex items-end p-5 font-display text-[3.5rem] leading-none tracking-[-0.04em] text-bordo" aria-hidden="true">{{ $post->association->initials() }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-2 p-5 sm:p-6">
        <p class="etichetta">
            @if ($date)<time datetime="{{ $date->toDateString() }}">{{ \Illuminate\Support\Str::ucfirst($date->translatedFormat($date->isCurrentYear() ? 'D j F' : 'j F Y')) }}</time>@endif
            @if ($post->isEvent() && $post->hasStartTime()) · ore {{ $post->event_starts_at->format('H:i') }}@endif
            @unless ($post->isEvent()) · Notizia @endunless
        </p>
        <h3 class="t-scheda">
            <a href="{{ $post->url() }}" class="no-underline after:absolute after:inset-0">{{ $post->title }}</a>
        </h3>
        <p class="mt-auto pt-2 text-[0.9375rem] text-ardesia">
            @if ($showAssociation){{ $post->association->name }}@endif
            @if ($showAssociation && $post->isEvent() && $post->event_location) · @endif
            @if ($post->isEvent() && $post->event_location){{ $post->event_location }}@endif
        </p>
    </div>
</article>
