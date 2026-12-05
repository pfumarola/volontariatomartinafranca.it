<x-layouts.modulo :title="$association ? 'Contatta '.$association->name : 'Contatti'">
    @if ($association)
        <div class="scheda">
            @if ($association->address) <p>{{ $association->address }}</p> @endif
            @if ($association->phone) <p>Tel. <a href="tel:{{ preg_replace('/[^0-9+]/', '', $association->phone) }}">{{ $association->phone }}</a></p> @endif
            @if ($association->email) <p><a href="mailto:{{ $association->email }}">{{ $association->email }}</a></p> @endif
        </div>
    @endif

    <form method="post" action="{{ $association ? route('associazione.contatti.invia', $association) : route('moduli.contatto.invia') }}" novalidate>
        @include('moduli._campi-comuni', ['phoneRequired' => false])

        <div class="campo">
            <label for="subject">Oggetto</label>
            <input type="text" id="subject" name="subject" value="{{ old('subject') }}" maxlength="255">
            @error('subject') <p class="errore">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="message">Messaggio *</label>
            <textarea id="message" name="message" rows="6" required maxlength="5000">{{ old('message') }}</textarea>
            @error('message') <p class="errore">{{ $message }}</p> @enderror
        </div>

        @include('moduli._consenso')
    </form>
</x-layouts.modulo>
