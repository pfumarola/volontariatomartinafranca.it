{{-- Campi presenti in tutti i moduli. --}}
@csrf

<div class="trappola" aria-hidden="true">
    <label for="{{ \App\Http\Requests\ContactRequestForm::HONEYPOT }}">Non compilare questo campo</label>
    <input type="text" id="{{ \App\Http\Requests\ContactRequestForm::HONEYPOT }}" name="{{ \App\Http\Requests\ContactRequestForm::HONEYPOT }}" tabindex="-1" autocomplete="off">
</div>

<div class="campo">
    <label for="name">Nome e cognome *</label>
    <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
    @error('name') <p class="errore">{{ $message }}</p> @enderror
</div>

<div class="campo">
    <label for="email">Email *</label>
    <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
    @error('email') <p class="errore">{{ $message }}</p> @enderror
</div>

<div class="campo">
    <label for="phone">Telefono{{ ($phoneRequired ?? true) ? ' *' : '' }}</label>
    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" @if ($phoneRequired ?? true) required @endif maxlength="50" autocomplete="tel">
    @error('phone') <p class="errore">{{ $message }}</p> @enderror
</div>
