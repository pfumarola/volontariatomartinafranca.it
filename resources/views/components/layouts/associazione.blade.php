@props(['title' => null, 'description' => null, 'image' => null])
{{-- $association e $menuAssociazione arrivano dal middleware ResolveMiniSito. --}}
<x-layouts.base
    :title="$title ? $title.' · '.$association->name : $association->name"
    :description="$description ?? $association->short_description"
    :image="$image ?? $association->coverUrl() ?? $association->logoUrl()">

    {{-- Barra della rete: sempre raggiungibile, anche dal telefono. --}}
    <div class="su-scuro bg-inchiostro text-sm text-[#E9E6DF]">
        <div class="contenitore flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="voce flex min-h-11 items-center gap-1.5 text-[#E9E6DF]">
                <x-sito.icona name="indietro" :size="16" />
                <span class="sm:hidden">{{ config('portale.nome') }}</span>
                <span class="hidden sm:inline">{{ config('portale.nome') }} · {{ config('portale.luogo') }}</span>
            </a>
            <a href="{{ route('associazioni') }}" class="voce flex min-h-11 items-center text-[#E9E6DF]">Tutte le associazioni</a>
        </div>
    </div>

    <x-sito.intestazione
        :items="$menuAssociazione"
        :label="'Menu di '.$association->name"
        :cta="$association->accepts_volunteers ? 'Unisciti a noi' : null"
        :cta-url="route('moduli.volontario', ['associazione' => $association->slug])">
        <x-slot:brand>
            <a href="{{ $association->url() }}" class="flex min-h-12 min-w-0 flex-1 items-center gap-3 no-underline desk:flex-none">
                <x-sito.logo-associazione :association="$association" size="md" />
                <span class="min-w-0 font-display text-[1.125rem] leading-tight font-medium tracking-[-0.015em] text-balance sm:text-[1.25rem]">{{ $association->name }}</span>
            </a>
        </x-slot:brand>
        <x-slot:extra>
            <p class="text-sm text-grigio">Fa parte della rete <a href="{{ route('home') }}" class="link">{{ config('portale.nome') }}</a> di {{ config('portale.luogo') }}.</p>
        </x-slot:extra>
    </x-sito.intestazione>

    <main id="contenuto" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="su-scuro bg-inchiostro text-[0.9375rem] text-nebbia">
        <div class="contenitore grid gap-8 py-12 sm:grid-cols-[1.4fr_1fr] sm:py-16">
            <div>
                <p class="font-display text-[1.75rem] leading-tight tracking-[-0.025em] text-white sm:text-[2.25rem]">{{ $association->name }}</p>
                @if ($association->short_description)
                    <p class="mt-3 max-w-[44ch]">{{ $association->short_description }}</p>
                @endif
            </div>
            <ul class="space-y-1.5 sm:pt-2">
                @if ($association->address)<li>{{ $association->address }}</li>@endif
                @if ($association->phone)<li><a href="{{ $association->telephoneHref() }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ $association->phone }}</a></li>@endif
                @if ($association->email)<li><a href="mailto:{{ $association->email }}" class="voce inline-flex min-h-11 items-center break-all text-[#E9E6DF]">{{ $association->email }}</a></li>@endif
                <li><a href="{{ $association->url('contatti') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">Scrivi all'associazione</a></li>
            </ul>
        </div>
        <div class="contenitore"><div class="flex flex-wrap items-center gap-x-6 gap-y-1 border-t border-notte py-4 text-[0.8125rem]">
            <span>Parte della rete <a href="{{ route('home') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ config('portale.nome') }} · {{ config('portale.luogo') }}</a>, coordinata dal {{ config('portale.cav.nome') }}</span>
            <a href="{{ route('privacy') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF] sm:ml-auto">Privacy</a>
            <a href="{{ url('gestione/'.$association->slug) }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">Area associazione</a>
        </div></div>
    </footer>
</x-layouts.base>
