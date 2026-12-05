{{-- Campi presenti in tutti i moduli. --}}
@csrf

<div class="absolute -left-[10000px] h-px w-px overflow-hidden" aria-hidden="true">
    <label for="{{ \App\Http\Requests\ContactRequestForm::HONEYPOT }}">Non compilare questo campo</label>
    <input type="text" id="{{ \App\Http\Requests\ContactRequestForm::HONEYPOT }}" name="{{ \App\Http\Requests\ContactRequestForm::HONEYPOT }}" tabindex="-1" autocomplete="off">
</div>

<x-sito.campo name="name" label="Nome e cognome" required autocomplete="name" maxlength="255" />
<x-sito.campo name="email" type="email" label="Email" required autocomplete="email" maxlength="255" />
<x-sito.campo name="phone" type="tel" label="Telefono" :required="$phoneRequired ?? true" autocomplete="tel" maxlength="50" />
