<x-filament-panels::page.simple>
    <nav aria-label="Associazioni" style="display: grid; gap: 0.75rem;">
        @foreach ($this->getAssociazioni() as $associazione)
            <x-filament::button
                tag="a"
                :href="$associazione['url']"
                color="gray"
                size="lg"
                outlined
                style="width: 100%; justify-content: flex-start;"
            >
                {{ $associazione['nome'] }}
            </x-filament::button>
        @endforeach
    </nav>

    <form method="POST" action="{{ filament()->getLogoutUrl() }}" style="text-align: center;">
        @csrf
        <x-filament::link tag="button" type="submit" color="gray">
            Esci
        </x-filament::link>
    </form>
</x-filament-panels::page.simple>
