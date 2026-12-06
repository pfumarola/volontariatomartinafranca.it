@php($cav = collect(['nome', 'descrizione', 'sede', 'indirizzo', 'telefono', 'email', 'facebook'])->mapWithKeys(fn ($k) => [$k => testo('cav.'.$k)]))
<footer class="su-scuro bg-inchiostro text-[0.9375rem] text-nebbia">
    <div class="contenitore grid gap-10 py-14 sm:grid-cols-2 sm:py-16 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
        <div>
            <p class="flex items-center gap-3 font-display text-[1.75rem] leading-tight tracking-[-0.025em] text-white">
                @if ($logo = \App\Support\TestiPortale::logo(scuro: true))
                    <img src="{{ $logo }}" alt="{{ \App\Support\TestiPortale::attivo('logo_nome') ? '' : testo('nome') }}" class="h-11 w-auto max-w-56 object-contain">
                @else
                    <x-sito.marchio class="text-white" :width="36" :height="36" />
                @endif
                @if (! $logo || \App\Support\TestiPortale::attivo('logo_nome'))
                    {{ testo('nome') }}
                @endif
            </p>
            <p class="mt-3 max-w-[36ch]">{{ testo('piede.descrizione') }}</p>
        </div>

        <div>
            <h2 class="text-sm font-medium text-white">{{ $cav['nome'] }}</h2>
            <ul class="mt-3 space-y-1">
                @if ($cav['sede'])<li>{{ $cav['sede'] }}</li>@endif
                @if ($cav['indirizzo'])<li>{{ $cav['indirizzo'] }}</li>@endif
                @if ($cav['telefono'])<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $cav['telefono']) }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ $cav['telefono'] }}</a></li>@endif
                @if ($cav['email'])<li><a href="mailto:{{ $cav['email'] }}" class="voce inline-flex min-h-11 items-center break-all text-[#E9E6DF]">{{ $cav['email'] }}</a></li>@endif
                @if ($cav['facebook'])<li><a href="{{ $cav['facebook'] }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]" rel="noopener">Facebook</a></li>@endif
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-medium text-white">{{ testo('piede.sito') }}</h2>
            <ul class="mt-3">
                <li><a href="{{ route('associazioni') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ testo('associazioni.titolo') }}</a></li>
                <li><a href="{{ route('eventi') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ testo('eventi.titolo') }}</a></li>
                <li><a href="{{ route('moduli.volontario') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ testo('menu.pulsante') }}</a></li>
                <li><a href="{{ route('moduli.iscrizione-associazione') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ testo('associazioni.invito_pulsante') }}</a></li>
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-medium text-white">{{ testo('piede.sostegno') }}</h2>
            <ul class="mt-3 space-y-1.5">
                @foreach (\App\Support\TestiPortale::righe('sostenitori') as $name)
                    <li>{{ $name }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="contenitore"><div class="flex flex-wrap items-center gap-x-6 gap-y-1 border-t border-notte py-4 text-[0.8125rem]">
        <span>© {{ now()->year }} {{ $cav['nome'] }}</span>
        <a href="{{ route('privacy') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF] sm:ml-auto">{{ testo('privacy.link') }}</a>
        <a href="{{ url('admin') }}" class="voce inline-flex min-h-11 items-center text-[#E9E6DF]">{{ testo('piede.area_riservata') }}</a>
    </div></div>
</footer>
