{{-- Visore a schermo intero per le foto (vedi app.js). --}}
<dialog data-lightbox-dialog aria-label="Foto" class="m-0 h-dvh max-h-none w-screen max-w-none bg-inchiostro/95 p-0 text-white backdrop:bg-inchiostro/80">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between gap-4 px-4 py-3">
            <p data-lightbox-contatore class="text-sm text-nebbia"></p>
            <button type="button" data-lightbox-chiudi class="pulsante min-h-11 bg-white/10 px-4 text-white hover:bg-white/20"><x-sito.icona name="chiudi" :size="18" />Chiudi</button>
        </div>
        <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16">
            <img alt="" class="max-h-full max-w-full rounded-lg object-contain">
            <button type="button" data-lightbox-prec aria-label="Foto precedente" class="absolute top-1/2 left-2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-inchiostro/70 text-white hover:bg-inchiostro sm:left-4"><x-sito.icona name="indietro" :size="24" /></button>
            <button type="button" data-lightbox-succ aria-label="Foto successiva" class="absolute top-1/2 right-2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-inchiostro/70 text-white hover:bg-inchiostro sm:right-4"><x-sito.icona name="avanti" :size="24" /></button>
        </div>
        <p data-lightbox-didascalia class="px-4 py-4 text-center text-[0.9375rem]"></p>
    </div>
</dialog>
