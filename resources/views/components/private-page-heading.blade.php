@props([
    'eyebrow',
    'title',
    'description' => null,
])

<header {{ $attributes->merge(['class' => 'private-page-heading']) }}>
    <div>
        <p class="private-page-heading__eyebrow">{{ $eyebrow }}</p>
        <h1 class="private-page-heading__title">{{ $title }}</h1>
        @if($description)
            <p class="private-page-heading__description">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="private-page-heading__actions">{{ $actions }}</div>
    @endisset
</header>
