@props(['name', 'size' => 20])
{{-- Icone a tratto, decorative: il testo accanto spiega l'azione. --}}
<svg {{ $attributes->merge(['width' => $size, 'height' => $size, 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.9', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true', 'class' => 'shrink-0']) }}>
    @switch($name)
        @case('freccia-destra')
            <path d="M5 12h14M13 6l6 6-6 6"/>
            @break
        @case('freccia-sinistra')
            <path d="M19 12H5M11 6l-6 6 6 6"/>
            @break
        @case('indietro')
            <path d="M15 5l-7 7 7 7"/>
            @break
        @case('avanti')
            <path d="M9 5l7 7-7 7"/>
            @break
        @case('chiudi')
            <path d="M6 6l12 12M18 6L6 18"/>
            @break
        @case('luogo')
            <path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>
            @break
        @case('orologio')
            <circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>
            @break
        @case('telefono')
            <path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>
            @break
        @case('email')
            <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5 12 13l8.5-6.5"/>
            @break
        @case('sito')
            <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/>
            @break
        @case('documento')
            <path d="M6 3h8l4 4v14H6z"/><path d="M12 10v6m-3-3 3 3 3-3"/>
            @break
        @case('cerca')
            <circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>
            @break
        @case('condividi')
            <path d="M12 3v12M7 8l5-5 5 5"/><path d="M5 13v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/>
            @break
        @case('facebook')
            <path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>
            @break
        @case('instagram')
            <rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.8"/><path d="M17.2 6.8h.01"/>
            @break
        @case('whatsapp')
            <path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9 9.5c.3 2.3 2.2 4.3 4.5 4.8l1-1.2 1.8.8c-.2 1.2-1.2 1.8-2.3 1.6A6.7 6.7 0 0 1 8.2 10c-.1-1.1.5-2.1 1.6-2.3l.8 1.8z"/>
            @break
    @endswitch
</svg>
