<x-mail::message>
# {{ $request->type->getLabel() }}

@if ($request->association)
Per: **{{ $request->association->name }}**
@endif

- **Nome:** {{ $request->name }}
- **Email:** {{ $request->email }}
@if ($request->phone)
- **Telefono:** {{ $request->phone }}
@endif
@if ($request->association_name)
- **Associazione da iscrivere:** {{ $request->association_name }}
@endif
@if ($request->subject)
- **Oggetto:** {{ $request->subject }}
@endif

@if ($request->message)
<x-mail::panel>
{{ $request->message }}
</x-mail::panel>
@endif

Per rispondere basta usare "Rispondi": il messaggio arriverà direttamente a {{ $request->name }}.

<x-mail::button :url="$panelUrl">
Apri le richieste nel pannello
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
