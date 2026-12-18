@extends('layouts.shareholder')
@section('title', $application->department->name.' ownership details | WAKS SOLAR')
@section('content')
<section>
    <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('shareholder.dashboard.departments') }}">← My departments</a>
    <p class="mt-6 text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Private department record</p>
    <h1 class="mt-3 font-display text-5xl">{{ $application->department->name }}</h1>
    <p class="mt-2 text-stone">{{ $application->shareholderLevel->name }} · {{ $application->reference }}</p>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <x-card>
            <h2 class="font-display text-2xl">Application</h2>
            <dl class="mt-4 divide-y divide-warm-border text-sm">
                <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Status</dt><dd class="font-semibold">{{ str_replace('_', ' ', $application->status) }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Submitted</dt><dd class="font-semibold">{{ $application->submitted_at?->format('j M Y') ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Application amount</dt><dd class="font-semibold"><x-money :amount-kobo="$application->amount_kobo" /></dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Verified contribution</dt><dd class="font-semibold"><x-money :amount-kobo="$verifiedContributionKobo" /></dd></div>
            </dl>
            <a class="button button-secondary mt-5" href="{{ route('applications.show', $application->reference) }}">Application timeline</a>
        </x-card>

        <x-card>
            <h2 class="font-display text-2xl">Ownership</h2>
            @if($application->ownershipRecord?->status === 'approved')
                <dl class="mt-4 divide-y divide-warm-border text-sm">
                    <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Ownership status</dt><dd class="font-semibold">Approved</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Approved contribution</dt><dd class="font-semibold"><x-money :amount-kobo="$application->ownershipRecord->contribution_amount_kobo" /></dd></div>
                    @if($application->ownershipRecord->ownership_units !== null)
                        <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Approved units</dt><dd class="font-semibold">{{ $application->ownershipRecord->ownership_units }}</dd></div>
                    @endif
                    @if($application->ownershipRecord->ownership_percentage !== null)
                        <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Approved interest</dt><dd class="font-semibold">{{ $application->ownershipRecord->ownership_percentage }}%</dd></div>
                    @endif
                    <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Approved date</dt><dd class="font-semibold">{{ $application->ownershipRecord->approved_at?->format('j M Y') ?? '—' }}</dd></div>
                </dl>
            @else
                <p class="mt-4 leading-7 text-stone">Ownership has not been approved. An application or payment alone is not confirmation of ownership.</p>
            @endif
        </x-card>
    </div>

    <section class="mt-8">
        <h2 class="font-display text-3xl">Certificates</h2>
        @php($certificates = $application->ownershipRecord?->certificates ?? collect())
        @if($certificates->isEmpty())
            <x-card class="mt-4"><x-empty-state title="No certificate issued" text="A certificate appears here only after ownership approval and certificate issuance." /></x-card>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach($certificates as $certificate)
                    <x-card>
                        <div class="flex items-start justify-between gap-4">
                            <div><p class="text-xs uppercase tracking-wide text-stone">Certificate</p><h3 class="mt-1 font-semibold">{{ $certificate->certificate_number }}</h3></div>
                            <x-status-badge variant="{{ $certificate->status === 'issued' ? 'gold' : 'neutral' }}">{{ $certificate->status }}</x-status-badge>
                        </div>
                        <p class="mt-3 text-sm text-stone">Issued {{ $certificate->issued_at?->format('j M Y') ?? 'date not available' }}</p>
                        @if($certificate->status === 'issued' && $certificate->document_path)
                            <a class="button button-secondary mt-4" href="{{ route('certificates.download', $certificate) }}">Download certificate</a>
                        @endif
                    </x-card>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-8">
        <h2 class="font-display text-3xl">Application history</h2>
        <x-card class="mt-4">
            @if($application->statusHistory->isEmpty())
                <p class="text-sm text-stone">No status history is available.</p>
            @else
                <ol class="space-y-4">
                    @foreach($application->statusHistory as $history)
                        <li class="flex gap-4">
                            <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                            <div><p class="font-semibold">{{ str_replace('_', ' ', $history->to_status) }}</p><p class="mt-1 text-sm text-stone">{{ $history->changed_at?->format('j M Y, g:i a') }}{{ $history->note ? ' · '.$history->note : '' }}</p></div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-card>
    </section>
</section>
@endsection
