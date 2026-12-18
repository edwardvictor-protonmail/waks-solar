@extends('layouts.admin')

@section('title', 'Distribution policy reviews | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Company administration</p>
        <h1 class="mt-3 font-display text-5xl">Distribution policy review</h1>
        @if(session('status') === 'distribution-policy-reviewed')
            <x-alert class="mt-6">Distribution policy decision recorded.</x-alert>
        @endif

        <div class="mt-8 space-y-5">
            @forelse($policies as $policy)
                <article class="card p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $policy->department->name }} · version {{ $policy->version }}</p>
                            <h2 class="mt-2 font-display text-2xl">{{ $policy->title }}</h2>
                        </div>
                        <x-status-badge variant="{{ $policy->status === 'approved' ? 'gold' : 'neutral' }}">{{ $policy->status }}</x-status-badge>
                    </div>
                    <p class="mt-4 whitespace-pre-line leading-7 text-stone">{{ $policy->policy_text }}</p>
                    <p class="mt-3 text-sm text-stone">Proposed by {{ $policy->creator?->name ?? 'Former account' }} · effective {{ $policy->effective_at?->format('j M Y, g:i a') }}</p>
                    @if($policy->status === 'draft')
                        <form method="POST" action="{{ route('admin.distribution-policies.review', $policy) }}" class="mt-5 grid gap-4 border-t border-warm-border pt-5 md:grid-cols-[180px_1fr_auto] md:items-end">
                            @csrf
                            <div>
                                <label class="mb-2 block text-sm font-bold" for="decision-{{ $policy->id }}">Decision</label>
                                <select class="form-control" id="decision-{{ $policy->id }}" name="decision" required>
                                    <option value="approved">Approve</option>
                                    <option value="rejected">Reject</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold" for="reason-{{ $policy->id }}">Reason</label>
                                <input class="form-control" id="reason-{{ $policy->id }}" name="reason" minlength="10" maxlength="2000" required>
                            </div>
                            <button class="button button-primary" type="submit">Record decision</button>
                        </form>
                    @endif
                    @foreach($policy->approvals as $approval)
                        <p class="mt-3 text-xs text-stone">{{ \Illuminate\Support\Str::headline($approval->decision) }} by {{ $approval->reviewer?->name ?? 'Former account' }} · {{ $approval->reason }}</p>
                    @endforeach
                </article>
            @empty
                <x-card><x-empty-state title="No distribution policies" text="Department managers may submit official policy proposals for company review." /></x-card>
            @endforelse
        </div>
        @if($policies->hasPages())
            <div class="mt-6">{{ $policies->links() }}</div>
        @endif
    </div>
</section>
@endsection
