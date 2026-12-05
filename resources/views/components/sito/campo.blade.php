@props(['name', 'label', 'type' => 'text', 'required' => false, 'help' => null, 'full' => false])
<div @class(['flex flex-col gap-1.5', 'sm:col-span-2' => $full])>
    <label for="{{ $name }}" class="text-sm font-semibold">{{ $label }}@if ($required)<span class="text-rosso" aria-hidden="true"> *</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-errore" @enderror
            {{ $attributes->merge(['rows' => 4, 'class' => 'campo-input py-2.5 leading-normal']) }}>{{ old($name) }}</textarea>
    @else
        <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-errore" @enderror
            {{ $attributes->merge(['class' => 'campo-input']) }}>
    @endif
    @if ($help)
        <p class="text-sm text-grigio">{{ $help }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-errore" class="campo-errore">{{ $message }}</p>
    @enderror
</div>
