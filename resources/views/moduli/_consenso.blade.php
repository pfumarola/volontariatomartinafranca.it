<div class="flex flex-col gap-1.5 sm:col-span-2">
    <label class="flex items-start gap-3 text-[0.9375rem]">
        <input type="checkbox" name="privacy" value="1" required @checked(old('privacy')) class="mt-0.5 size-5 shrink-0 accent-blu" @error('privacy') aria-invalid="true" @enderror>
        <span>Ho letto l'<a href="{{ route('privacy') }}" target="_blank" class="font-medium text-blu">informativa sulla privacy</a> e acconsento al trattamento dei miei dati per rispondere a questa richiesta.<span class="text-rosso" aria-hidden="true"> *</span></span>
    </label>
    @error('privacy') <p class="campo-errore">{{ $message }}</p> @enderror
</div>

<div class="flex flex-col gap-3 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-grigio"><span class="text-rosso" aria-hidden="true">*</span> Campi obbligatori</p>
    <button type="submit" class="pulsante-pieno w-full sm:w-auto">{{ $submit ?? 'Invia la richiesta' }}</button>
</div>
