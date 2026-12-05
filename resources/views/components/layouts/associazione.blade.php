@props(['title' => null, 'description' => null, 'image' => null])
{{-- $association e $menuAssociazione arrivano dal middleware ResolveMiniSito. --}}
<x-layouts.base
    :title="$title ? $title.' · '.$association->name : $association->name"
    :description="$description ?? $association->short_description"
    :image="$image ?? $association->coverUrl() ?? $association->logoUrl()">

    {{-- Barra della rete: sempre raggiungibile, anche dal telefono. --}}
    <div class="su-scuro bg-inchiostro text-sm text-[#E9E6DF]">
        <div class="contenitore flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-1.5 text-[#E9E6DF] no-underline hover:underline">
                <x-sito.icona name="indietro" :size="16" />
                <span class="sm:hidden">{{ config('portale.nome') }}</span>
                <span class="hidden sm:inline">{{ config('portale.nome') }} · {{ config('portale.luogo') }}</span>
            </a>
            <a href="{{ route('associazioni') }}" class="flex min-h-11 items-center text-[#E9E6DF] no-underline hover:underline">Tutte le associazioni</a>
        </div>
    </div>

    <x-sito.intestazione
        :items="$menuAssociazione"
        :label="'Menu di '.$association->name"
        :cta="$association->accepts_volunteers ? 'Unisciti a noi' : null"
        :cta-url="route('moduli.volontario', ['associazione' => $association->slug])">
        <x-slot:brand>
            <a href="{{ $association->url() }}" class="flex min-h-12 min-w-0 flex-1 items-center gap-3 no-underline xl:flex-none">
                <x-sito.logo-associazione :association="$association" size="md" />
                <span class="min-w-0 font-display text-lg leading-tight font-extrabold text-balance sm:text-[1.375rem]">{{ $association->name }}</span>
            </a>
        </x-slot:brand>
        <x-slot:extra>
            <p class="text-sm text-grigio">Fa parte della rete <a href="{{ route('home') }}" class="font-semibold text-inchiostro">{{ config('portale.nome') }}</a> di {{ config('portale.luogo') }}.</p>
        </x-slot:extra>
    </x-sito.intestazione>

    <main id="contenuto" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="su-scuro bg-inchiostro text-sm text-nebbia">
        <div class="contenitore flex flex-col gap-6 py-10 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="font-display text-lg font-extrabold text-white">{{ $association->name }}</p>
                <ul class="mt-2 space-y-1">
                    @if ($association->address)<li>{{ $association->address }}</li>@endif
                    @if ($association->phone)<li><a href="{{ $association->telephoneHref() }}" class="text-[#E9E6DF]">{{ $association->phone }}</a></li>@endif
                    @if ($association->email)<li><a href="mailto:{{ $association->email }}" class="break-all text-[#E9E6DF]">{{ $association->email }}</a></li>@endif
                </ul>
            </div>
            <p class="max-w-[34ch]">Parte della rete <a href="{{ route('home') }}" class="text-[#E9E6DF]">{{ config('portale.nome') }} · {{ config('portale.luogo') }}</a>, coordinata dal {{ config('portale.cav.nome') }}.</p>
        </div>
        <div class="contenitore flex flex-wrap gap-x-6 gap-y-2 border-t border-notte py-5 text-[0.8125rem]">
            <a href="{{ route('privacy') }}" class="text-[#E9E6DF]">Privacy</a>
            <a href="{{ url('gestione/'.$association->slug) }}" class="text-[#E9E6DF]">Area associazione</a>
        </div>
    </footer>
</x-layouts.base>
