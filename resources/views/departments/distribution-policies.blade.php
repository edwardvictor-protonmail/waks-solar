@extends('layouts.public')

@section('title', 'Distribution policies | '.$department->name.' | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide max-w-5xl">
        <x-breadcrumb :items="[['label' => $department->name, 'url' => route('departments.dashboard', $department->slug)], ['label' => 'Distribution policies']]" />
        <p class="mt-8 text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Official policy control</p>
        <h1 class="mt-3 font-display text-5xl">{{ $department->name }} distribution policies</h1>
        <p class="mt-3 max-w-3xl leading-7 text-stone">A company administrator must formally approve and activate a policy before a distribution can be proposed. No shareholder entitlement or return is inferred here.</p>

        @if(session('status') === 'distribution-policy-proposed')
            <x-alert class="mt-6">Policy version {{ session('policy-version') }} was submitted for company approval.</x-alert>
        @endif

        <x-card class="mt-8">
            <h2 class="font-display text-2xl">Propose a policy version</h2>
            <form method="POST" action="{{ route('departments.dashboard.distribution-policies.store', $department->slug) }}" class="mt-5 space-y-5">
                @csrf
                <div>
                    <label class="mb-2 block text-sm font-bold" for="title">Policy title</label>
                    <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="180" required>
                    @error('title')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="policy_text">Official policy text</label>
                    <textarea class="form-control min-h-40" id="policy_text" name="policy_text" maxlength="20000" required>{{ old('policy_text') }}</textarea>
                    @error('policy_text')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div class="max-w-sm">
                    <label class="mb-2 block text-sm font-bold" for="effective_at">Proposed effective date</label>
                    <input class="form-control" id="effective_at" name="effective_at" type="datetime-local" value="{{ old('effective_at') }}" required>
                    @error('effective_at')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <button class="button button-primary" type="submit">Submit for approval</button>
                @error('policy')<p role="alert" class="text-sm text-red-800">{{ $message }}</p>@enderror
            </form>
        </x-card>

        <div class="mt-8">
            <h2 class="font-display text-3xl">Policy history</h2>
            <div class="mt-4 space-y-4">
                @forelse($policies as $policy)
                    <article class="card p-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">Version {{ $policy->version }}</p>
                                <h3 class="mt-1 font-display text-2xl">{{ $policy->title }}</h3>
                            </div>
                            <x-status-badge variant="{{ $policy->status === 'approved' ? 'gold' : 'neutral' }}">{{ $policy->status }}</x-status-badge>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-stone">{{ $policy->policy_text }}</p>
                        <p class="mt-3 text-xs text-stone">Proposed by {{ $policy->creator?->name ?? 'Former account' }} · effective {{ $policy->effective_at?->format('j M Y, g:i a') ?? 'not set' }}</p>
                        @foreach($policy->approvals as $approval)
                            <p class="mt-2 text-xs text-stone">{{ \Illuminate\Support\Str::headline($approval->decision) }} by {{ $approval->reviewer?->name ?? 'Former account' }} · {{ $approval->reason }}</p>
                        @endforeach
                    </article>
                @empty
                    <x-card><x-empty-state title="No policy proposed" text="Distribution creation remains unavailable until an official policy is submitted and approved." /></x-card>
                @endforelse
            </div>
            @if($policies->hasPages())
                <div class="mt-5">{{ $policies->links() }}</div>
            @endif
        </div>
    </div>
</section>
@endsection
