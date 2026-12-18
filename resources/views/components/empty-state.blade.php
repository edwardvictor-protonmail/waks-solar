@props(['title', 'text' => null])
<div {{ $attributes->merge(['class' => 'mt-6 border border-warm-border px-5 py-8 text-center']) }}>
    <svg class="mx-auto text-gold" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path d="M4 5h16v14H4zM4 9h16M8 13h3"/>
    </svg>
    <h3 class="mt-4 font-display text-2xl">{{ $title }}</h3>
    @if($text)
        <p class="mt-2 text-sm leading-6 text-stone">{{ $text }}</p>
    @endif
</div>
