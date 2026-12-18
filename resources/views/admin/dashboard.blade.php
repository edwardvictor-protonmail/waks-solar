@extends('layouts.admin')

@section('title', 'Company control panel | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Company control panel</p>
    <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-5xl">Administration overview</h1>
            <p class="mt-2 text-sm text-stone">Operational counts from current WAKS SOLAR records.</p>
        </div>
        <p class="text-sm text-stone">{{ now()->format('j M Y · H:i') }}</p>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label' => 'Registered shareholders', 'value' => $metrics['shareholders'], 'route' => 'admin.shareholders.index'],
            ['label' => 'Active departments', 'value' => $metrics['activeDepartments'], 'route' => 'admin.departments.index'],
            ['label' => 'Pending applications', 'value' => $metrics['pendingApplications'], 'route' => 'admin.applications.index'],
            ['label' => 'Payment reviews', 'value' => $metrics['paymentReviews'], 'route' => 'admin.payment-reviews.index'],
            ['label' => 'Ownership approvals', 'value' => $metrics['ownershipApprovals'], 'route' => 'admin.ownership-reviews.index'],
            ['label' => 'Issued certificates', 'value' => $metrics['issuedCertificates'], 'route' => 'admin.certificates.index'],
            ['label' => 'Reports to publish', 'value' => $metrics['reportsAwaitingPublication'], 'route' => 'admin.financial-reports.index'],
            ['label' => 'Pending complaints', 'value' => $metrics['pendingComplaints'], 'route' => 'admin.support-tickets.index'],
        ] as $metric)
            <a href="{{ route($metric['route']) }}" class="block border border-warm-border bg-white p-5 no-underline transition hover:border-[#B9975B]">
                <p class="text-sm font-semibold text-stone">{{ $metric['label'] }}</p>
                <p class="mt-3 font-display text-4xl text-ink">{{ number_format($metric['value']) }}</p>
                <span class="mt-3 inline-block text-xs font-bold uppercase tracking-wide text-[#806840]">Open section →</span>
            </a>
        @endforeach
    </div>

    <div class="mt-10 grid gap-8 xl:grid-cols-[1.4fr_.6fr]">
        <section>
            <div class="flex items-end justify-between gap-4">
                <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Immutable record stream</p><h2 class="mt-2 font-display text-3xl">Recent administrative activity</h2></div>
                @can('view-audit-logs')<a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('admin.audit-logs.index') }}">All audit events</a>@endcan
            </div>
            <div class="mt-4 overflow-x-auto border border-warm-border bg-white">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="border-b border-warm-border bg-ivory text-xs uppercase tracking-wide text-stone"><tr><th class="px-4 py-3">Event</th><th class="px-4 py-3">Administrator</th><th class="px-4 py-3">Record</th><th class="px-4 py-3">When</th></tr></thead>
                    <tbody class="divide-y divide-warm-border">
                        @forelse($recentActivity as $event)
                            <tr>
                                <td class="px-4 py-3 font-semibold">{{ str_replace('.', ' · ', $event->event) }}</td>
                                <td class="px-4 py-3">{{ $event->actor?->name ?? 'System / removed user' }}</td>
                                <td class="px-4 py-3 text-stone">{{ class_basename($event->auditable_type) }} #{{ $event->auditable_id }}</td>
                                <td class="px-4 py-3 text-stone">{{ $event->occurred_at?->format('j M Y, H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-stone">No administrative activity recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2 class="font-display text-3xl">Quick access</h2>
            <div class="mt-4 grid gap-3">
                @can('manage-share-levels')<a class="border border-warm-border bg-white p-4 font-semibold no-underline hover:border-[#B9975B]" href="{{ route('admin.share-levels.index') }}">Configure contribution levels <span class="mt-1 block text-xs font-normal text-stone">Changes are versioned in the audit history.</span></a>@endcan
                @can('manage-department-offerings')<a class="border border-warm-border bg-white p-4 font-semibold no-underline hover:border-[#B9975B]" href="{{ route('admin.department-offerings.index') }}">Manage department availability <span class="mt-1 block text-xs font-normal text-stone">Withdraw published offers without deleting them.</span></a>@endcan
                @can('manage-announcements')<a class="border border-warm-border bg-white p-4 font-semibold no-underline hover:border-[#B9975B]" href="{{ route('admin.announcements.index') }}">Publish official announcements</a>@endcan
                @can('manage-support-tickets')<a class="border border-warm-border bg-white p-4 font-semibold no-underline hover:border-[#B9975B]" href="{{ route('admin.support-tickets.index') }}">Assign complaints and support cases</a>@endcan
            </div>
        </section>
    </div>
</section>
@endsection
