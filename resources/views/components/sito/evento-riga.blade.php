@props(['post', 'showAssociation' => false])
{{-- Riga di elenco: data, titolo, luogo. Tutta la riga è cliccabile. --}}
@php($date = $post->displayDate())
<article class="group relative flex items-start gap-5 py-6 sm:items-center sm:gap-8">
    <div class="w-14 shrink-0 pt-0.5 sm:w-20 sm:pt-0">
        @if ($date)
            <x-sito.data :date="$date" size="lg" class="w-full" />
        @endif
    </div>
    <div class="flex min-w-0 flex-1 flex-col gap-1.5">
        @if ($showAssociation)
            <span class="etichetta">{{ $post->association->name }}</span>
        @endif
        <h3 class="t-scheda sm:text-[1.375rem]">
            <a href="{{ $post->url() }}" class="voce no-underline after:absolute after:inset-0 [background-position:0_100%]">{{ $post->title }}</a>
        </h3>
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-[0.9375rem] text-ardesia">
            @if ($post->isEvent())
                @if ($post->event_location)
                    <span class="flex items-start gap-1.5"><x-sito.icona name="luogo" :size="16" class="mt-1 text-grigio" />{{ $post->event_location }}</span>
                @endif
                @if ($post->hasStartTime())
                    <span class="flex items-center gap-1.5"><x-sito.icona name="orologio" :size="16" class="text-grigio" />ore {{ $post->event_starts_at->format('H:i') }}</span>
                @endif
            @else
                <span>{{ $post->summary(120) }}</span>
            @endif
        </p>
    </div>
    @if ($image = $post->imageUrl())
        <div class="zoom hidden aspect-[4/3] w-36 shrink-0 overflow-hidden rounded-pannello bg-pietra-scura md:block lg:w-44">
            <img src="{{ $image }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-[400ms] group-hover:scale-[1.03] group-hover:duration-[600ms]">
        </div>
    @endif
</article>
