@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'align' => 'left',
])
<header class="{{ $align === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-3xl' }}">
    @if($eyebrow)
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">{{ $eyebrow }}</p>
    @endif
    <h2 class="mt-4 font-display text-4xl leading-tight text-ink sm:text-5xl">{{ $title }}</h2>
    @if($description)
        <p class="mt-5 max-w-2xl leading-7 text-stone {{ $align === 'center' ? 'mx-auto' : '' }}">{{ $description }}</p>
    @endif
</header>
