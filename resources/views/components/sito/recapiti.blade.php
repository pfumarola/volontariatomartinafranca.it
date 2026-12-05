@props(['association'])
{{-- Recapiti dell'associazione su fondo blu. --}}
<div class="flex flex-col gap-4">
    <ul class="space-y-3">
        @if ($association->address)
            <li class="flex gap-3"><x-sito.icona name="luogo" class="mt-0.5" /><span>{{ $association->address }}</span></li>
        @endif
        @if ($association->phone)
            <li class="flex gap-3"><x-sito.icona name="telefono" class="mt-0.5" /><a href="{{ $association->telephoneHref() }}" class="text-white">{{ $association->phone }}</a></li>
        @endif
        @if ($association->email)
            <li class="flex gap-3"><x-sito.icona name="email" class="mt-0.5" /><a href="mailto:{{ $association->email }}" class="break-all text-white">{{ $association->email }}</a></li>
        @endif
        @if ($association->website)
            <li class="flex gap-3"><x-sito.icona name="sito" class="mt-0.5" /><a href="{{ $association->website }}" class="break-all text-white" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($association->website, '/')) }}</a></li>
        @endif
    </ul>
    <div class="flex flex-wrap gap-2">
        @if ($association->facebook_url)
            <a href="{{ $association->facebook_url }}" rel="noopener" class="pulsante min-h-11 bg-white/10 px-4 text-white hover:bg-white/20"><x-sito.icona name="facebook" :size="18" />Facebook</a>
        @endif
        @if ($association->instagram_url)
            <a href="{{ $association->instagram_url }}" rel="noopener" class="pulsante min-h-11 bg-white/10 px-4 text-white hover:bg-white/20"><x-sito.icona name="instagram" :size="18" />Instagram</a>
        @endif
        <a href="{{ $association->url('contatti') }}" class="pulsante min-h-11 bg-white px-4 text-inchiostro hover:bg-pietra">Scrivici</a>
    </div>
</div>
