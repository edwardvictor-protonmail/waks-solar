@props(['department', 'priority' => false])

@php
    $stockImages = [
        'hotels' => ['file' => 'hotels.webp', 'alt' => 'a calm, contemporary hotel lobby'],
        'hospitals' => ['file' => 'hospitals.webp', 'alt' => 'a healthcare professional holding a stethoscope'],
        'rental-houses' => ['file' => 'rental-houses.webp', 'alt' => 'a modern residential home'],
        'rental-shops' => ['file' => 'rental-shops.webp', 'alt' => 'a contemporary retail interior'],
        'vehicles' => ['file' => 'vehicles.webp', 'alt' => 'a fleet of transport vans'],
        'farms' => ['file' => 'farms.webp', 'alt' => 'rows of crops in an agricultural field'],
        'livestock-and-mammals' => ['file' => 'livestock-and-mammals.webp', 'alt' => 'cattle grazing in a field'],
        'poultry-and-chicken-farming' => ['file' => 'poultry-and-chicken-farming.webp', 'alt' => 'a hen in a farm setting'],
        'pure-water' => ['file' => 'pure-water.webp', 'alt' => 'a group of water bottles'],
        'pottery' => ['file' => 'pottery.webp', 'alt' => 'handmade ceramic cups on a shelf'],
        'book-and-publishing' => ['file' => 'book-and-publishing.webp', 'alt' => 'a shelf of books'],
        'furniture' => ['file' => 'furniture.webp', 'alt' => 'a wooden table in an interior'],
        'warehouses' => ['file' => 'warehouses.webp', 'alt' => 'cardboard boxes stored on warehouse shelving'],
        'provision-stores' => ['file' => 'provision-stores.webp', 'alt' => 'fresh produce displayed at a market'],
        'palm-oil' => ['file' => 'palm-oil.webp', 'alt' => 'palm trees along a rural road'],
        'rice-farming' => ['file' => 'rice-farming.webp', 'alt' => 'golden rice stalks in a field'],
        'bakery' => ['file' => 'bakery.webp', 'alt' => 'fresh bread displayed on a bakery shelf'],
        'fishing' => ['file' => 'fishing.webp', 'alt' => 'a wooden fishing boat at sea'],
        'solar-energy-business' => ['file' => 'solar-energy-business.webp', 'alt' => 'solar panels in a field'],
        'construction-and-property-development' => ['file' => 'construction-and-property-development.webp', 'alt' => 'an aerial view of a construction site'],
    ];
    $stockImage = $stockImages[$department->slug] ?? null;
    $approvedImageUrl = $department->is_published && $department->image_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($department->image_path)
        : null;
    $imageUrl = $approvedImageUrl ?? ($stockImage ? asset('images/departments/'.$stockImage['file']) : null);
    $isIllustrative = $approvedImageUrl === null && $stockImage !== null;
@endphp

@if($imageUrl)
    <figure {{ $attributes->merge(['class' => 'department-photo']) }}>
        <img
            class="department-photo__image"
            src="{{ $imageUrl }}"
            alt="{{ $isIllustrative ? 'Illustrative stock photograph for '.$department->name.': '.$stockImage['alt'].'. Not a WAKS SOLAR company asset.' : $department->name.' department image' }}"
            loading="{{ $priority ? 'eager' : 'lazy' }}"
            decoding="async"
            @if($priority) fetchpriority="high" @endif
        >
        <figcaption class="department-photo__caption">
            {{ $isIllustrative ? 'Illustrative stock photograph · not a company asset' : 'Approved department image' }}
        </figcaption>
    </figure>
@else
    <div {{ $attributes->merge(['class' => 'department-placeholder']) }}
        role="img"
        aria-label="Official image for {{ $department->name }} has not been approved">
        <span class="text-xs font-bold uppercase tracking-[0.24em] text-champagne">WAKS SOLAR</span>
        <span class="mt-4 font-display text-2xl text-ivory">Department profile</span>
        <span class="mt-2 text-xs text-[#CBC7BE]">Official image awaiting approval</span>
    </div>
@endif
