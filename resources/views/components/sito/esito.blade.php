@if (session('status'))
    <div role="status" {{ $attributes->class(['flex items-start gap-3 rounded-pannello border border-linea bg-superficie px-5 py-4 text-inchiostro']) }}>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mt-0.5 shrink-0"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
        <p class="font-medium">{{ session('status') }}</p>
    </div>
@endif
