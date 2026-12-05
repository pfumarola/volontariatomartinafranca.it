<x-layouts.associazione :title="$page->title">
    <x-sito.titolo-pagina :title="$page->title" />

    <div class="contenitore pb-16 sm:pb-20">
        <div class="testo text-lg">{{ \App\Support\TestoRicco::render($page->body) }}</div>
    </div>
</x-layouts.associazione>
