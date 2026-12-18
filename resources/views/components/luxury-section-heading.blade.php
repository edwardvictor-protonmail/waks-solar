@props([
    'eyebrow',
    'title',
    'emphasis' => null,
    'description' => null,
    'light' => false,
])

<div {{ $attributes->merge(['class' => 'luxury-section-heading']) }}>
    <p class="luxury-section-heading__eyebrow {{ $light ? 'luxury-section-heading__eyebrow--light' : '' }}">{{ $eyebrow }}</p>
    <h2 class="luxury-section-heading__title {{ $light ? 'luxury-section-heading__title--light' : '' }}">
        {{ $title }}
        @if($emphasis)
            <em>{{ $emphasis }}</em>
        @endif
    </h2>
    @if($description)
        <p class="luxury-section-heading__description {{ $light ? 'luxury-section-heading__description--light' : '' }}">{{ $description }}</p>
    @endif
</div>
