@props(['documents', 'id' => null])
<ul @if ($id) id="{{ $id }}" @endif>
    @foreach ($documents as $document)
        <li data-testo="{{ \Illuminate\Support\Str::lower($document->title.' '.$document->description) }}">
            <a href="{{ $document->url() }}" class="group flex min-h-14 items-center gap-3.5 border-t border-linea py-3.5 no-underline" @if ($document->original_name) download="{{ $document->original_name }}" @endif>
                <x-sito.icona name="documento" :size="22" class="text-blu group-hover:text-rosso" />
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="font-medium group-hover:text-rosso">{{ $document->title }}</span>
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
