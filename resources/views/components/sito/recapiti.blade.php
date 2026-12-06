@props(['association'])
{{-- Recapiti dell'associazione, su fondo chiaro. --}}
<div class="flex flex-col gap-6">
    <ul class="righe text-[1.0625rem]">
        @if ($association->address)
            <li class="flex gap-3 py-3.5"><x-sito.icona name="luogo" class="mt-0.5 text-grigio" /><span>{{ $association->address }}</span></li>
        @endif
        @if ($association->phone)
            <li class="flex gap-3 py-3.5"><x-sito.icona name="telefono" class="mt-0.5 text-grigio" /><a href="{{ $association->telephoneHref() }}" class="link">{{ $association->phone }}</a></li>
        @endif
        @if ($association->email)
            <li class="flex gap-3 py-3.5"><x-sito.icona name="email" class="mt-0.5 text-grigio" /><a href="mailto:{{ $association->email }}" class="link break-all">{{ $association->email }}</a></li>
        @endif
        @if ($association->website)
            <li class="flex gap-3 py-3.5"><x-sito.icona name="sito" class="mt-0.5 text-grigio" /><a href="{{ $association->website }}" class="link break-all" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($association->website, '/')) }}</a></li>
        @endif
        @if ($association->facebook_url)
            <li class="flex gap-3 py-3.5"><x-sito.icona name="facebook" class="mt-0.5 text-grigio" /><a href="{{ $association->facebook_url }}" class="link" rel="noopener">Facebook</a></li>
        @endif
        @if ($association->instagram_url)
            <li class="flex gap-3 py-3.5"><x-sito.icona name="instagram" class="mt-0.5 text-grigio" /><a href="{{ $association->instagram_url }}" class="link" rel="noopener">Instagram</a></li>
        @endif
    </ul>
    @unless (request()->routeIs('associazione.contatti') || request()->is($association->slug.'/contatti'))
        <a href="{{ $association->url('contatti') }}" class="pulsante-bordo self-start">Scrivi all'associazione</a>
    @endunless
</div>
