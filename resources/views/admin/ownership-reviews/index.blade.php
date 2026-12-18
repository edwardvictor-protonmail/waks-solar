@extends('layouts.admin')

@section('title', 'Ownership reviews | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Company administration</p>
        <h1 class="mt-4 font-display text-5xl">Ownership approval</h1>
        <p class="mt-4 max-w-3xl leading-7 text-stone">Payment approval and legal ownership approval are separate. Allocation values are read only from the formally approved rule.</p>
        @if(session('status') === 'ownership-review-awaiting-approval')
            <x-alert class="mt-6">Your decision was recorded. The ownership record remains pending until all required distinct reviewers approve it.</x-alert>
        @elseif(session('status') === 'ownership-review-rejected')
            <x-alert class="mt-6">The ownership application was rejected and the decision was recorded.</x-alert>
        @elseif(session('status') === 'ownership-approved-certificate-pending-assets')
            <x-alert class="mt-6" title="Ownership approved; certificate pending">
                The ownership record is approved, but no certificate has been issued. {{ session('certificate-setup-message') }}
            </x-alert>
        @elseif(session('status') === 'ownership-approved-certificate-issued')
            <x-alert class="mt-6">Ownership and its digital certificate were approved and issued.</x-alert>
        @endif
        @if($errors->any())
            <x-alert class="mt-6" title="Review could not be saved">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </x-alert>
        @endif
        <div class="mt-8 space-y-6">
            @forelse($applications as $application)
                @php($rule = $application->allocationRule)
                @php($allocation = $rule?->rule_data['allocations_by_level'][$application->shareholderLevel->code] ?? null)
                @php($ruleApproved = $rule && $rule->department_id === $application->department_id && $rule->isCurrentlyApproved())
                @php($approvals = $application->ownershipApprovals->where('decision', 'approved'))
                <x-card>
                    <div class="flex flex-col justify-between gap-4 border-b border-warm-border pb-5 sm:flex-row">
                        <div>
                            <h2 class="font-display text-3xl">{{ $application->department->name }}</h2>
                            <p class="mt-1 text-sm text-stone">{{ $application->applicant_name_snapshot }} · {{ $application->shareholder_number_snapshot }}</p>
                            <p class="mt-1 text-sm text-stone">{{ $application->reference }} · {{ $application->shareholderLevel->name }}</p>
                        </div>
                        <x-status-badge>{{ \Illuminate\Support\Str::headline($application->status) }}</x-status-badge>
                    </div>
                    <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-stone">Verified contribution</dt>
                            <dd class="mt-1 font-semibold"><x-money :amount-kobo="$application->amount_kobo" /> {{ $application->currency }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wide text-stone">Approved allocation rule</dt>
                            <dd class="mt-1 font-semibold">{{ $rule?->name ?? 'No rule linked' }}{{ $rule ? ' · v'.$rule->version : '' }}</dd>
                            <dd class="text-sm text-stone">{{ $ruleApproved ? 'Formally approved and effective' : 'Missing, unapproved or not effective' }}</dd>
                        </div>
                    </dl>
                    @if($allocation && $ruleApproved)
                        <div class="mt-5 flex flex-wrap gap-x-8 gap-y-3 border-y border-warm-border py-4">
                            @if(isset($allocation['ownership_units']))
                                <p class="text-sm"><span class="text-stone">Approved units:</span> <strong>{{ $allocation['ownership_units'] }}</strong></p>
                            @endif
                            @if(isset($allocation['ownership_percentage']))
                                <p class="text-sm"><span class="text-stone">Approved interest:</span> <strong>{{ $allocation['ownership_percentage'] }}%</strong></p>
                            @endif
                        </div>
                    @else
                        <x-alert class="mt-5">Ownership approval is blocked until this approved rule includes an allocation for the selected shareholder level.</x-alert>
                    @endif
                    <p class="mt-4 text-sm text-stone">
                        Required distinct reviewers: {{ $application->ownershipApprovals->first()?->required_approvals_snapshot ?? config('ownership.approvals_required', 1) }}.
                        Approved decisions recorded: {{ $approvals->unique('reviewed_by')->count() }}.
                    </p>
                    @if($ruleApproved && $allocation)
                        <form method="POST" action="{{ route('admin.ownership-reviews.review', $application->reference) }}" class="mt-5 grid gap-4 md:grid-cols-[200px_minmax(0,1fr)_auto] md:items-end">
                            @csrf
                            <div>
                                <label class="mb-2 block text-sm font-bold" for="ownership-decision-{{ $application->id }}">Decision</label>
                                <select class="form-control" id="ownership-decision-{{ $application->id }}" name="decision" required>
                                    <option value="approved">Approve ownership</option>
                                    <option value="rejected">Reject ownership</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold" for="ownership-reason-{{ $application->id }}">Mandatory decision reason</label>
                                <input class="form-control" id="ownership-reason-{{ $application->id }}" name="reason" minlength="5" maxlength="2000" required>
                            </div>
                            <button class="button button-primary" type="submit">Record decision</button>
                        </form>
                    @endif
                </x-card>
            @empty
                <x-empty-state title="No ownership reviews" text="A shareholder application appears here only after its payment is administrator-approved." />
            @endforelse
        </div>
        <div class="mt-8">{{ $applications->links() }}</div>
    </div>
</section>
@endsection
