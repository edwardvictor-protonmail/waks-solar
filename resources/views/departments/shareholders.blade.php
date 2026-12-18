@extends('layouts.department-dashboard')

@section('title', 'Shareholders | '.$department->name.' | WAKS SOLAR')

@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Department shareholder records</p>
    <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-5xl">Shareholders</h1>
            <p class="mt-2 text-sm text-stone">{{ $department->name }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('departments.dashboard.shareholders', $department->slug) }}" class="mt-6 grid gap-4 border border-warm-border bg-white/60 p-4 sm:grid-cols-[1fr_220px_auto] sm:items-end">
        <div>
            <label class="mb-2 block text-sm font-bold" for="q">Search department records</label>
            <input class="form-control" id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Name, shareholder ID or level">
        </div>
        <div>
            <label class="mb-2 block text-sm font-bold" for="ownership">Ownership status</label>
            <select class="form-control" id="ownership" name="ownership">
                <option value="">All applications</option>
                <option value="approved" @selected(($filters['ownership'] ?? '') === 'approved')>Approved</option>
                <option value="pending" @selected(($filters['ownership'] ?? '') === 'pending')>Pending</option>
                <option value="not_approved" @selected(($filters['ownership'] ?? '') === 'not_approved')>Not approved</option>
            </select>
        </div>
        <button class="button button-primary" type="submit">Apply filters</button>
    </form>

    <div class="mt-6 card p-0">
        @if($applications->isEmpty())
            <x-empty-state title="No shareholder records" text="Applications for this department will appear here after shareholders submit them." />
        @else
            <div class="table-shell">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-b border-warm-border bg-white/60 text-xs uppercase tracking-wide text-stone">
                        <tr>
                            <th class="px-5 py-4">Shareholder</th>
                            <th class="px-5 py-4">Application</th>
                            <th class="px-5 py-4">Level / contribution</th>
                            <th class="px-5 py-4">Application status</th>
                            <th class="px-5 py-4">Ownership</th>
                            <th class="px-5 py-4">Certificate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-warm-border">
                        @foreach($applications as $application)
                            @php
                                $profile = $application->shareholderProfile;
                                $ownership = $application->ownershipRecord;
                                $certificate = $ownership?->certificates->first();
                            @endphp
                            <tr>
                                <td class="px-5 py-4">
                                    <span class="font-semibold">{{ $application->applicant_name_snapshot ?? $profile?->user?->name ?? 'Former shareholder' }}</span>
                                    <span class="mt-1 block text-xs text-stone">{{ $application->shareholder_number_snapshot ?? $profile?->shareholder_number ?? 'No shareholder ID' }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-semibold">{{ $application->reference }}</span>
                                    <span class="mt-1 block text-xs text-stone">{{ $application->submitted_at?->format('j M Y') ?? 'Date not recorded' }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="font-semibold">{{ $application->shareholderLevel->name }}</span>
                                    <span class="mt-1 block text-xs text-stone"><x-money :amount-kobo="$application->amount_kobo" /></span>
                                </td>
                                <td class="px-5 py-4"><x-status-badge>{{ str_replace('_', ' ', $application->status) }}</x-status-badge></td>
                                <td class="px-5 py-4">
                                    @if($ownership)
                                        <x-status-badge variant="{{ $ownership->status === 'approved' ? 'gold' : 'neutral' }}">{{ str_replace('_', ' ', $ownership->status) }}</x-status-badge>
                                        @if($ownership->ownership_units !== null)
                                            <span class="mt-1 block text-xs text-stone">{{ $ownership->ownership_units }} units</span>
                                        @elseif($ownership->ownership_percentage !== null)
                                            <span class="mt-1 block text-xs text-stone">{{ $ownership->ownership_percentage }}% interest</span>
                                        @endif
                                    @else
                                        <x-status-badge>Not approved</x-status-badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if($certificate)
                                        <span class="font-semibold">{{ str_replace('_', ' ', $certificate->status) }}</span>
                                        @if($certificate->certificate_number)
                                            <span class="mt-1 block text-xs text-stone">{{ $certificate->certificate_number }}</span>
                                        @endif
                                    @else
                                        <span class="text-stone">Not issued</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($applications->hasPages())
                <div class="border-t border-warm-border px-5 py-4">{{ $applications->links() }}</div>
            @endif
        @endif
    </div>
</section>
@endsection
