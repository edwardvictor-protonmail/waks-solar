@extends('layouts.public')

@section('title', 'Departments | WAKS SOLAR')
@section('description', 'Browse independent WAKS SOLAR business departments and their officially published information.')

@section('content')
<section class="directory-intro section-space">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Departments']]" />
        <div class="directory-intro__grid">
            <div class="max-w-3xl" data-reveal>
                <p class="eyebrow">Department directory</p>
                <h1 class="section-title font-display">Independent business departments.</h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-stone">
                    Each department is a separate ownership category, with its own information and review process.
                </p>
                <p class="mt-4 max-w-2xl text-sm leading-6 text-stone">
                    Photographs are illustrative stock imagery unless a department has an approved company image. No products or inventory are represented.
                </p>
            </div>
            <aside class="glass-panel glass-panel--light directory-note" data-reveal>
                <p class="eyebrow">A clear distinction</p>
                <h2 class="mt-3 font-display text-3xl text-ink">Contribution is not ownership.</h2>
                <p class="mt-3 text-sm leading-6 text-stone">
                    Ownership is recorded only after the separate formal approval process.
                </p>
            </aside>
        </div>
    </div>
</section>

<section class="directory-content section-space">
    <div class="container-wide">
        <form method="GET" action="{{ route('departments.index') }}" class="glass-panel glass-panel--light directory-filters" aria-label="Filter departments" data-reveal>
            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_220px_auto] sm:items-end">
                <div>
                    <label for="department-search" class="mb-2 block text-sm font-bold">Search departments</label>
                    <input id="department-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search by department or published description">
                </div>
                <div>
                    <label for="department-status" class="mb-2 block text-sm font-bold">Status</label>
                    <select id="department-status" class="form-control" name="status">
                        <option value="">All statuses</option>
                        @foreach(['draft' => 'Draft', 'active' => 'Active', 'suspended' => 'Suspended'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" class="button button-primary">Apply filters</button>
                    @if(($filters['q'] ?? '') !== '' || ($filters['status'] ?? '') !== '')
                        <a class="text-link text-sm" href="{{ route('departments.index') }}">Clear</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="directory-results-heading">
            <p class="text-sm text-stone" role="status">
                {{ $departments->count() }} {{ \Illuminate\Support\Str::plural('department', $departments->count()) }} found.
            </p>
            <p class="text-xs uppercase tracking-[0.14em] text-stone">Independent categories · official records only</p>
        </div>

        <div class="department-grid">
            @forelse($departments as $department)
                <article class="department-card" data-reveal>
                    <a class="department-card__link" href="{{ route('departments.show', $department->slug) }}">
                        <x-department-placeholder :department="$department" />
                        <div class="department-card__body">
                            <div class="flex items-start justify-between gap-3">
                                <span class="department-card__number">Department {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <x-status-badge :variant="$department->status === 'active' ? 'gold' : 'neutral'">
                                    {{ \Illuminate\Support\Str::headline($department->status) }}
                                </x-status-badge>
                            </div>
                            <h2 class="mt-4 font-display text-[28px] leading-8 text-ink">{{ $department->name }}</h2>
                            <p class="mt-3 min-h-12 text-sm leading-6 text-stone">
                                {{ \Illuminate\Support\Str::limit(
                                    $department->is_published
                                        ? $department->description
                                        : 'Official department information is awaiting publication.',
                                    140,
                                ) }}
                            </p>
                            <span class="department-card__action">View department <span aria-hidden="true">→</span></span>
                        </div>
                    </a>
                </article>
            @empty
                <x-empty-state
                    title="No departments match those filters"
                    text="Try another search or clear the status filter."
                    class="col-span-full"
                />
            @endforelse
        </div>
    </div>
</section>
@endsection
