<div class="campo">
    <label class="consenso">
        <input type="checkbox" name="privacy" value="1" required @checked(old('privacy'))>
        <span>Ho letto l'<a href="{{ url('privacy') }}" target="_blank">informativa sulla privacy</a> e acconsento al trattamento dei miei dati per rispondere a questa richiesta. *</span>
    </label>
    @error('privacy') <p class="errore">{{ $message }}</p> @enderror
</div>

<button type="submit">Invia</button>
