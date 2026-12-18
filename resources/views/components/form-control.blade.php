@props(['label', 'name', 'type' => 'text'])
<label class="block" for="{{ $name }}">
    <span class="mb-2 block text-sm font-bold">{{ $label }}</span>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->merge(['class' => 'form-control liquid-glass-control']) }}>
</label>
