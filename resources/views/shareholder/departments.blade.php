@extends('layouts.shareholder')
@section('title', 'My departments | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Your portfolio</p>
    <h1 class="mt-3 font-display text-5xl">My departments</h1>
    <p class="mt-3 max-w-2xl leading-7 text-stone">Each row is a department application. Ownership is shown only when formally approved.</p>

    <div class="mt-8 space-y-4">
        @forelse($applications as $application)
            @php
                $ownership = $application->ownershipRecord;
                $certificateAvailable = $ownership?->certificates->contains(fn ($certificate) => $certificate->status === 'issued' && $certificate->document_path !== null) ?? false;
            @endphp
            <article class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#806840]">{{ $application->department->name }}</p>
                        <h2 class="mt-2 font-display text-2xl">{{ $application->shareholderLevel->name }}</h2>
                        <p class="mt-1 text-sm text-stone">Application {{ $application->reference }}</p>
                    </div>
                    <a class="button button-secondary" href="{{ route('shareholder.dashboard.department', $application->reference) }}">View details</a>
                </div>
                <dl class="mt-5 grid gap-4 border-t border-warm-border pt-5 sm:grid-cols-2 xl:grid-cols-4">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone">Application</dt><dd class="mt-2"><x-status-badge>{{ str_replace('_', ' ', $application->status) }}</x-status-badge></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone">Ownership</dt><dd class="mt-2"><x-status-badge variant="{{ $ownership?->status === 'approved' ? 'gold' : 'neutral' }}">{{ $ownership?->status ? str_replace('_', ' ', $ownership->status) : 'Not approved' }}</x-status-badge></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone">Verified contribution</dt><dd class="mt-2 font-semibold"><x-money :amount-kobo="$application->verified_contribution_kobo" /></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone">Certificate</dt><dd class="mt-2 text-sm font-semibold">{{ $certificateAvailable ? 'Available to download' : 'Not issued' }}</dd></div>
                </dl>
            </article>
        @empty
            <x-card>
                <x-empty-state title="No department activity yet" text="When you submit a department application, it will appear here with its current status." />
                <a class="button button-secondary mt-4" href="{{ route('departments.index') }}">Browse departments</a>
            </x-card>
        @endforelse
    </div>
    @if($applications->hasPages())
        <div class="mt-6">{{ $applications->links() }}</div>
    @endif
</section>
@endsection
