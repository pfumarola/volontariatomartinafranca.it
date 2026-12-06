<x-layouts.associazione :title="$page->title" :description="\App\Support\Seo::plain($page->body, 160) ?: null" :source="$page">
    <x-sito.titolo-pagina :title="$page->title" />

    <div class="contenitore pb-20 sm:pb-28">
        <div class="testo text-lg">{{ \App\Support\TestoRicco::render($page->body) }}</div>
    </div>
</x-layouts.associazione>
