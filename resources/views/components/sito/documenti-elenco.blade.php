@props(['documents', 'id' => null])
<ul @if ($id) id="{{ $id }}" @endif>
    @foreach ($documents as $document)
        <li data-testo="{{ \Illuminate\Support\Str::lower($document->title.' '.$document->description) }}">
            <a href="{{ $document->url() }}" class="group flex min-h-16 items-center gap-4 border-t border-linea py-4 no-underline" @if ($document->original_name) download="{{ $document->original_name }}" @endif>
                <x-sito.icona name="documento" :size="22" class="text-grigio" />
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="voce self-start font-medium [background-position:0_100%] group-hover:[background-size:100%_1px]">{{ $document->title }}</span>
                    @if ($document->description)
                        <span class="text-sm text-grigio">{{ $document->description }}</span>
                    @endif
                </span>
                <span class="shrink-0 text-right text-sm text-grigio">
                    {{ $document->extension() }}@if ($size = $document->humanSize()) · {{ $size }}@endif
                    @if ($document->document_date)
                        <span class="block">{{ $document->document_date->translatedFormat('M Y') }}</span>
                    @endif
                </span>
            </a>
        </li>
    @endforeach
</ul>
