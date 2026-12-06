<x-layouts.portale title="Diventa volontario" description="Lascia i tuoi recapiti e scegli un'associazione: ti ricontatteranno per conoscerti.">
    <section id="volontario" data-entrata aria-labelledby="titolo-volontario" class="contenitore grid gap-12 pt-12 pb-20 sm:pt-20 sm:pb-28 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-5">
            <h1 id="titolo-volontario" class="t-h1 lg:text-[4rem]">Diventa volontario</h1>
            <p data-segue class="t-lead mt-6 max-w-[40ch]">Lascia i tuoi recapiti e, se vuoi, scegli l'associazione che ti interessa: ti ricontatta lei o il {{ config('portale.cav.nome') }}.</p>
            <p data-segue class="mt-5 max-w-[40ch] text-ardesia">Non sai da dove cominciare? <a href="{{ route('associazioni') }}" class="link">Guarda le associazioni</a> o lascia la scelta a noi.</p>
        </div>
        <div class="flex flex-col gap-4 lg:col-span-7">
            <x-sito.esito />
            @include('moduli._volontario-form')
        </div>
    </section>
</x-layouts.portale>
