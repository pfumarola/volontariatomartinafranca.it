@php($cav = config('portale.cav'))
<footer class="su-scuro bg-inchiostro text-[0.9375rem] text-[#E9E6DF]">
    <div class="contenitore grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div>
            <p class="flex items-center gap-3 font-display text-xl font-extrabold text-white">
                <x-sito.marchio class="text-white" :width="34" :height="34" />
                {{ config('portale.nome') }} · {{ config('portale.luogo') }}
            </p>
            <p class="mt-3 max-w-[36ch] text-nebbia">Un progetto del {{ $cav['descrizione'] }} di Martina Franca con il sostegno del {{ config('portale.csv.nome') }}.</p>
        </div>

        <div>
            <h2 class="font-semibold text-white">{{ $cav['nome'] }}</h2>
            <ul class="mt-2 space-y-1.5 text-nebbia">
                @if ($cav['sede'])<li>{{ $cav['sede'] }}</li>@endif
                @if ($cav['indirizzo'])<li>{{ $cav['indirizzo'] }}</li>@endif
                @if ($cav['telefono'])<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $cav['telefono']) }}" class="text-[#E9E6DF]">{{ $cav['telefono'] }}</a></li>@endif
                @if ($cav['email'])<li><a href="mailto:{{ $cav['email'] }}" class="break-all text-[#E9E6DF]">{{ $cav['email'] }}</a></li>@endif
                @if ($cav['facebook'])<li><a href="{{ $cav['facebook'] }}" class="text-[#E9E6DF]" rel="noopener">Facebook</a></li>@endif
            </ul>
        </div>

        <div>
            <h2 class="font-semibold text-white">Il sito</h2>
            <ul class="mt-2 space-y-1.5">
                <li><a href="{{ route('associazioni') }}" class="text-[#E9E6DF]">Le associazioni</a></li>
                <li><a href="{{ route('eventi') }}" class="text-[#E9E6DF]">Eventi della rete</a></li>
                <li><a href="{{ route('moduli.volontario') }}" class="text-[#E9E6DF]">Diventa volontario</a></li>
                <li><a href="{{ route('moduli.iscrizione-associazione') }}" class="text-[#E9E6DF]">Iscrivi la tua associazione</a></li>
            </ul>
        </div>

        <div>
            <h2 class="font-semibold text-white">Con il sostegno di</h2>
            <ul class="mt-2 space-y-1.5 text-nebbia">
                @foreach (config('portale.sostenitori') as $name)
                    <li>{{ $name }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="contenitore flex flex-wrap gap-x-6 gap-y-2 border-t border-notte py-5 text-[0.8125rem] text-nebbia">
        <a href="{{ route('privacy') }}" class="text-[#E9E6DF]">Privacy</a>
        <a href="{{ url('admin') }}" class="text-[#E9E6DF]">Area riservata</a>
        <span class="sm:ml-auto">© {{ now()->year }} {{ $cav['nome'] }}</span>
    </div>
</footer>
