@props([
    'value',
    'label',
    'detail' => null,
])

<article {{ $attributes->merge(['class' => 'premium-stat glass-panel']) }}>
    <p class="premium-stat__value">{{ $value }}</p>
    <p class="premium-stat__label">{{ $label }}</p>
    @if($detail)
        <p class="premium-stat__detail">{{ $detail }}</p>
    @endif
</article>
