@props(['title', 'open' => false])
<dialog {{ $open ? 'open' : '' }} {{ $attributes->merge(['class' => 'liquid-glass-modal m-auto max-w-lg border border-warm-border bg-ivory p-0 shadow-xl']) }}>
    <div class="flex items-center justify-between border-b border-warm-border px-6 py-4">
        <h2 class="font-display text-2xl">{{ $title }}</h2>
    </div>
    <div class="p-6">{{ $slot }}</div>
</dialog>
