<x-layouts.portale title="Diventa volontario" description="Lascia i tuoi recapiti e scegli un'associazione: ti ricontatteranno per conoscerti.">
    <section id="volontario" class="su-scuro bg-rosso text-white">
        <div class="contenitore grid gap-10 py-12 sm:py-16 lg:grid-cols-[1fr_1.15fr] lg:gap-12">
            <div>
                <p class="mb-3 text-sm font-semibold tracking-[0.08em] uppercase">Diventa volontario</p>
                <h1 class="titolo-display text-[2.5rem] leading-[1.02] text-balance sm:text-[3.5rem]">Hai qualche ora libera? C'è chi la aspetta.</h1>
                <p class="mt-5 max-w-[40ch] text-lg">Lasciaci i tuoi recapiti e, se vuoi, scegli l'associazione che ti interessa: ti ricontatteranno loro o il {{ config('portale.cav.nome') }}.</p>
                <p class="mt-4 max-w-[40ch]">Non sai da dove cominciare? <a href="{{ route('associazioni') }}" class="font-semibold text-white">Guarda le associazioni</a> o lascia la scelta a noi.</p>
            </div>
            <div class="flex flex-col gap-4">
                <x-sito.esito class="bg-white text-inchiostro [&_svg]:text-blu" />
                @include('moduli._volontario-form')
            </div>
        </div>
    </section>
</x-layouts.portale>
