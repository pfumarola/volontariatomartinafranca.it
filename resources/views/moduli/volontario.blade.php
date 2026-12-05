<x-layouts.modulo title="Diventa volontario">
    <p class="intro">
        Vuoi dedicare un po' del tuo tempo agli altri? Lasciaci i tuoi recapiti e,
        se vuoi, scegli l'associazione che ti interessa: ti ricontatteranno loro o il CAV.
    </p>

    <form method="post" action="{{ route('moduli.volontario.invia') }}" novalidate>
        @include('moduli._campi-comuni')

        <div class="campo">
            <label for="association_id">Associazione</label>
            <select id="association_id" name="association_id">
                <option value="">Nessuna preferenza: consigliatemi voi</option>
                @foreach ($associations as $item)
                    <option value="{{ $item->id }}" @selected((string) old('association_id', $selectedAssociationId) === (string) $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
            @error('association_id') <p class="errore">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="message">Qualcosa su di te</label>
            <textarea id="message" name="message" rows="5" maxlength="5000">{{ old('message') }}</textarea>
            <p class="aiuto">Facoltativo: disponibilità, interessi, competenze.</p>
            @error('message') <p class="errore">{{ $message }}</p> @enderror
        </div>

        @include('moduli._consenso')
    </form>
</x-layouts.modulo>
