{{-- Modulo aspiranti volontari: pagina dedicata e home del portale. --}}
<form method="post" action="{{ route('moduli.volontario.invia') }}#volontario" novalidate
    class="relative grid gap-4 rounded-[1.25rem] bg-white p-5 text-inchiostro sm:grid-cols-2 sm:p-7">
    @if ($compact ?? false)
        <x-sito.esito class="sm:col-span-2" />
    @endif

    @include('moduli._campi-comuni')

    <div class="flex flex-col gap-1.5">
        <label for="association_id" class="text-sm font-semibold">Associazione</label>
        <select id="association_id" name="association_id" class="campo-input" @error('association_id') aria-invalid="true" @enderror>
            <option value="">Non so ancora, consigliatemi</option>
            @foreach ($associations as $item)
                <option value="{{ $item->id }}" @selected((string) old('association_id', $selectedAssociationId) === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
        @error('association_id') <p class="campo-errore">{{ $message }}</p> @enderror
    </div>

    <x-sito.campo name="message" type="textarea" label="Cosa ti piacerebbe fare" :rows="3" maxlength="5000" full
        help="Facoltativo: disponibilità, interessi, competenze." />

    @include('moduli._consenso')
</form>
