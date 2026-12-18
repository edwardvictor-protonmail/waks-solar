@extends('layouts.public')

@section('title', $department->name.' | WAKS SOLAR')
@section('description', $department->is_published ? $department->description : 'Official department information is awaiting publication.')

@section('content')
<section class="department-page-intro section-space">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Departments', 'url' => route('departments.index')], ['label' => $department->name]]" />
        <div class="department-page-intro__heading">
            <div data-reveal>
                <p class="eyebrow">Independent department</p>
                <h1 class="section-title font-display">{{ $department->name }}</h1>
                <p class="mt-5 max-w-2xl leading-7 text-stone">
                    Separate applications, payment review and approved ownership records for this department.
                </p>
            </div>
            <x-status-badge :variant="$department->status === 'active' ? 'gold' : 'neutral'">
                {{ \Illuminate\Support\Str::headline($department->status) }}
            </x-status-badge>
        </div>
    </div>
</section>

<section class="department-feature section-space">
    <div class="container-wide">
        <x-department-placeholder :department="$department" :priority="true" class="department-detail-photo" />
    </div>
</section>

<section class="department-details section-space">
    <div class="container-wide grid items-start gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(280px,.8fr)]">
        <div class="department-details__main space-y-8">
            <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Department overview</p>
                <h2 class="mt-3 font-display text-3xl">Official information</h2>
                @if($department->is_published)
                    <p class="mt-5 whitespace-pre-line leading-7 text-stone">{{ $department->description }}</p>
                @else
                    <x-empty-state
                        title="Information awaiting publication"
                        text="Official details for this department have not been published yet."
                        class="mt-5"
                    />
                @endif
            </x-card>

            <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Shareholder information</p>
                <h2 class="mt-3 font-display text-3xl">Separate records, clear approvals</h2>
                <p class="mt-5 leading-7 text-stone">
                    Applications, payments and approved ownership records are maintained separately for this department.
                    Individual shareholder details and unapproved totals are not displayed publicly.
                </p>
                @if($department->status === 'suspended')
                    <x-alert title="Applications are paused" class="mt-6">
                        This department is suspended. New shareholder applications are not accepted.
                    </x-alert>
                @elseif($canStartApplication && $offerings->isNotEmpty())
                    <x-alert title="Approved levels available" class="mt-6">
                        Select an available level below to review its approved terms and start an application.
                    </x-alert>
                @else
                    <x-alert title="Online applications are not open" class="mt-6">
                        Department information is available for review. There is no eligible approved share offering for new applications.
                    </x-alert>
                @endif
            </x-card>

            <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Company-configured amounts</p>
                <h2 class="mt-3 font-display text-3xl">Shareholder levels</h2>
                <div class="mt-2 divide-y divide-warm-border">
                    @forelse($shareholderLevels as $level)
                        @php($offering = $offerings->firstWhere('shareholder_level_id', $level->id))
                        <div class="flex flex-col justify-between gap-3 py-5 sm:flex-row sm:items-center">
                            <div>
                                <h3 class="font-bold text-ink">{{ $level->name }}</h3>
                                <p class="mt-1 text-sm text-stone"><x-money :amount-kobo="$level->amount_kobo" /></p>
                                @if($offering)
                                    <p class="mt-1 text-xs text-stone">
                                        Approved offer version {{ $offering->version }} · {{ $offering->approved_at->toFormattedDateString() }}
                                    </p>
                                @endif
                            </div>
                            <div class="flex flex-col items-start gap-2 sm:items-end">
                                @if($offering && $canStartApplication)
                                    <x-status-badge variant="gold">Approved offer</x-status-badge>
                                    <a class="button button-primary" href="{{ route('applications.create', ['department' => $department->slug, 'offering' => $offering->id]) }}">
                                        Select this level
                                    </a>
                                @elseif($offering)
                                    <x-status-badge>Applications paused</x-status-badge>
                                @else
                                    <x-status-badge>Not currently available</x-status-badge>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-5 text-sm text-stone">Company-configured levels will appear here when available.</div>
                    @endforelse
                </div>
                <p class="mt-5 text-xs leading-5 text-stone">Contribution amounts are not ownership percentages or units. Ownership is recorded only after the separate approval process.</p>
            </x-card>

            <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Department records</p>
                <h2 class="mt-3 font-display text-3xl">Financial reports</h2>
                @forelse($reports as $report)
                    <div class="mt-5 flex flex-col justify-between gap-3 border-t border-warm-border pt-5 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="font-bold text-ink">{{ $report->title }}</h3>
                            <p class="mt-1 text-sm text-stone">
                                {{ $report->period_start->toFormattedDateString() }} – {{ $report->period_end->toFormattedDateString() }}
                            </p>
                        </div>
                        <a class="button button-quiet" href="{{ route('departments.reports.download', ['department' => $department->slug, 'report' => $report]) }}">
                            View published report
                        </a>
                    </div>
                @empty
                    <x-empty-state
                        title="No published financial reports"
                        text="Approved financial reports will appear here when officially published."
                        class="mt-5"
                    />
                @endforelse
            </x-card>

            <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Official notices</p>
                <h2 class="mt-3 font-display text-3xl">Announcements</h2>
                @forelse($announcements as $announcement)
                    <article class="mt-5 border-t border-warm-border pt-5">
                        <p class="text-xs font-semibold text-stone">{{ $announcement->published_at->toFormattedDateString() }}</p>
                        <h3 class="mt-2 font-display text-2xl text-ink">{{ $announcement->title }}</h3>
                        <p class="mt-3 whitespace-pre-line leading-7 text-stone">{{ $announcement->body }}</p>
                    </article>
                @empty
                    <x-empty-state
                        title="No published department announcements"
                        text="Approved public notices will appear here after official publication."
                        class="mt-5"
                    />
                @endforelse
            </x-card>

            <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Progress and milestones</p>
                <h2 class="mt-3 font-display text-3xl">Development updates</h2>
                @forelse($developmentUpdates as $update)
                    <article class="mt-5 border-t border-warm-border pt-5">
                        <p class="text-xs font-semibold text-stone">{{ $update->published_at->toFormattedDateString() }}</p>
                        <h3 class="mt-2 font-display text-2xl text-ink">{{ $update->title }}</h3>
                        <p class="mt-3 whitespace-pre-line leading-7 text-stone">{{ $update->body }}</p>
                    </article>
                @empty
                    <x-empty-state
                        title="No published development updates"
                        text="Approved department milestones will appear here after official publication."
                        class="mt-5"
                    />
                @endforelse
            </x-card>
        </div>

        <aside class="department-details__aside space-y-6 lg:sticky lg:top-8">
            @if($fundingTargetKobo !== null)
                <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Published department target</p>
                    <h2 class="mt-3 font-display text-2xl">Funding target</h2>
                    <p class="mt-4 text-2xl font-bold text-ink"><x-money :amount-kobo="$fundingTargetKobo" /></p>
                    <p class="mt-2 text-xs leading-5 text-stone">This target was supplied by an administrator and published with the department. No funding progress is calculated or implied.</p>
                </x-card>
            @endif

            <x-card class="glass-panel glass-panel--light public-info-card" data-reveal>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Department status</p>
                <h2 class="mt-3 font-display text-2xl">{{ \Illuminate\Support\Str::headline($department->status) }}</h2>
                <p class="mt-3 text-sm leading-6 text-stone">
                    @if($department->status === 'suspended')
                        New applications are paused while this department is suspended.
                    @elseif($department->status === 'draft')
                        This department is being prepared; public details remain limited to approved information.
                    @else
                        Published information is shown here as it becomes available.
                    @endif
                </p>
            </x-card>
        </aside>
    </div>
</section>
@endsection
