<x-layouts.modulo title="Iscrivi la tua associazione">
    <p class="intro">
        La tua associazione opera a Martina Franca e vuole far parte della rete?
        Compila il modulo: il CAV ti ricontatterà per attivare il vostro mini sito.
    </p>

    <form method="post" action="{{ route('moduli.iscrizione-associazione.invia') }}" novalidate>
        @include('moduli._campi-comuni')

        <div class="campo">
            <label for="association_name">Nome dell'associazione *</label>
            <input type="text" id="association_name" name="association_name" value="{{ old('association_name') }}" required maxlength="255">
            @error('association_name') <p class="errore">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="message">Messaggio</label>
            <textarea id="message" name="message" rows="5" maxlength="5000">{{ old('message') }}</textarea>
            @error('message') <p class="errore">{{ $message }}</p> @enderror
        </div>

        @include('moduli._consenso')
    </form>
</x-layouts.modulo>
