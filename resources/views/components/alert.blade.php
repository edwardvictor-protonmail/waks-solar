@props(['title' => null])
<div role="status" {{ $attributes->merge(['class' => 'alert liquid-glass-alert']) }}>
    @if($title)<p class="font-bold">{{ $title }}</p>@endif
    <div class="mt-1 text-sm leading-6 text-stone">{{ $slot }}</div>
</div>
