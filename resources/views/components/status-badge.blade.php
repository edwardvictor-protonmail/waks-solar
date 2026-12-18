@props(['variant' => 'neutral'])
<span {{ $attributes->merge(['class' => 'status-badge liquid-glass-status '.($variant === 'gold' ? 'status-badge--gold' : '')]) }}>
    {{ $slot }}
</span>
