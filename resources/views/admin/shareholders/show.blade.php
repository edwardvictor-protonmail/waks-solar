@extends('layouts.admin')
@section('title', 'Shareholder record | WAKS SOLAR')
@section('content')
<section class="mx-auto max-w-5xl">
    <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('admin.shareholders.index') }}">← Shareholder directory</a>
    <div class="mt-5 flex flex-wrap items-start justify-between gap-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Private account record</p>
            <h1 class="mt-2 font-display text-5xl">{{ $shareholder->user->name }}</h1>
            <p class="mt-2 text-stone">{{ $shareholder->shareholder_number }} · {{ $shareholder->user->email }}</p>
        </div>
        <x-status-badge variant="{{ $shareholder->status === 'verified' ? 'gold' : 'neutral' }}">{{ \Illuminate\Support\Str::headline($shareholder->status) }}</x-status-badge>
    </div>
    <div class="mt-7 grid gap-4 md:grid-cols-2">
        <x-card><p class="text-xs font-bold uppercase tracking-wide text-stone">Contact and account</p><dl class="mt-4 space-y-3 text-sm"><div><dt class="text-stone">Phone</dt><dd class="font-semibold">{{ $shareholder->phone_number ?? 'Not supplied' }}</dd></div><div><dt class="text-stone">Email verified</dt><dd class="font-semibold">{{ $shareholder->user->email_verified_at ? 'Yes' : 'No' }}</dd></div><div><dt class="text-stone">Account created</dt><dd class="font-semibold">{{ $shareholder->user->created_at?->format('j M Y') }}</dd></div><div><dt class="text-stone">Residential address</dt><dd class="font-semibold">{{ $shareholder->residential_address ?? 'Not supplied' }}</dd></div><div><dt class="text-stone">Date of birth</dt><dd class="font-semibold">{{ $shareholder->date_of_birth?->format('j M Y') ?? 'Not supplied' }}</dd></div></dl></x-card>
        <x-card>
            <p class="text-xs font-bold uppercase tracking-wide text-stone">Account restriction</p>
            <p class="mt-3 text-sm leading-6 text-stone">Restrict access only for a documented operational or security reason. Restoration returns the account to its last recorded pre-restriction status.</p>
            <form method="POST" action="{{ route('admin.shareholders.status', $shareholder) }}" class="mt-4 space-y-3" onsubmit="return confirm('Confirm this account status change?')">
                @csrf
                @if($shareholder->status === 'suspended')
                    <input type="hidden" name="action" value="restore">
                    <label class="block text-sm font-bold" for="restore-reason">Reason for restoring access</label>
                    <textarea id="restore-reason" class="form-control" name="reason" minlength="10" maxlength="2000" required></textarea>
                    <button class="button button-primary" type="submit">Restore account</button>
                @else
                    <input type="hidden" name="action" value="suspend">
                    <label class="block text-sm font-bold" for="suspend-reason">Reason for restriction</label>
                    <textarea id="suspend-reason" class="form-control" name="reason" minlength="10" maxlength="2000" required></textarea>
                    <button class="button border-red-800 bg-red-800 text-white" type="submit">Restrict account</button>
                @endif
            </form>
        </x-card>
    </div>
    <section class="mt-8">
        <h2 class="font-display text-3xl">Identity verification cases</h2>
        <div class="mt-4 space-y-3">
            @forelse($shareholder->identityVerifications as $verification)
                <x-card>
                    <div class="flex flex-wrap justify-between gap-3"><div><p class="font-semibold">{{ \Illuminate\Support\Str::headline($verification->verification_type) }}</p><p class="mt-1 text-sm text-stone">Submitted {{ $verification->created_at->format('j M Y') }} · {{ $verification->documents->count() }} private document(s)</p></div><x-status-badge>{{ \Illuminate\Support\Str::headline($verification->status) }}</x-status-badge></div>
                    @can('review-identity')<a class="mt-3 inline-flex text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('admin.identity-reviews.index') }}">Open identity review queue</a>@endcan
                </x-card>
            @empty
                <x-empty-state title="No identity cases" text="No identity verification record has been submitted." />
            @endforelse
        </div>
    </section>
    <section class="mt-8">
        <h2 class="font-display text-3xl">Account status history</h2>
        <div class="mt-4 divide-y divide-warm-border border border-warm-border bg-white">
            @forelse($shareholder->statusHistory as $history)
                <div class="p-4 text-sm"><p class="font-semibold">{{ \Illuminate\Support\Str::headline($history->from_status) }} → {{ \Illuminate\Support\Str::headline($history->to_status) }} · {{ $history->changed_at->format('j M Y, H:i') }}</p><p class="mt-1 text-stone">{{ $history->reason }} · by {{ $history->actor?->name ?? 'Former administrator' }}</p></div>
            @empty
                <p class="p-4 text-sm text-stone">No account status changes recorded.</p>
            @endforelse
        </div>
    </section>
</section>
@endsection
