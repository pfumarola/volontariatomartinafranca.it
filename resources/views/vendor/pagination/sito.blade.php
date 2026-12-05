@if ($paginator->hasPages())
    <nav aria-label="Pagine" class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-linea pt-6">
        @if ($paginator->onFirstPage())
            <span class="pulsante border-[1.5px] border-linea text-grigio" aria-disabled="true"><x-sito.icona name="freccia-sinistra" :size="18" />Più recenti</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="pulsante-bordo"><x-sito.icona name="freccia-sinistra" :size="18" />Più recenti</a>
        @endif

        <span class="text-sm text-grigio">Pagina {{ $paginator->currentPage() }} di {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="pulsante-bordo">Meno recenti<x-sito.icona name="freccia-destra" :size="18" /></a>
        @else
            <span class="pulsante border-[1.5px] border-linea text-grigio" aria-disabled="true">Meno recenti<x-sito.icona name="freccia-destra" :size="18" /></span>
        @endif
    </nav>
@endif
