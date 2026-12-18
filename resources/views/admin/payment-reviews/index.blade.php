@extends('layouts.admin')

@section('title', 'Payment reviews | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Company administration</p>
        <h1 class="mt-4 font-display text-5xl">Verified payment review</h1>
        <p class="mt-4 max-w-3xl leading-7 text-stone">Provider verification is not administrator approval. Every decision is retained with the reviewer's reason.</p>
        @if(session('status') === 'payment-review-approved' || session('status') === 'payment-review-rejected')
            <x-alert class="mt-6">The payment decision and reason have been recorded.</x-alert>
        @endif
        @if($errors->any())
            <x-alert class="mt-6" title="Review could not be saved">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </x-alert>
        @endif
        <div class="mt-8 space-y-6">
            @forelse($payments as $payment)
                @php($application = $payment->application)
                @php($verification = $payment->providerEvents->last()?->safe_metadata ?? [])
                <x-card>
                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-stone">Shareholder</p>
                            <p class="mt-1 font-bold">{{ $application->applicant_name_snapshot }}</p>
                            <p class="text-sm text-stone">Shareholder ID: {{ $application->shareholder_number_snapshot }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-stone">Application</p>
                            <p class="mt-1 font-semibold">{{ $application->reference }}</p>
                            <p class="text-sm text-stone">{{ $application->department->name }} · {{ $application->shareholderLevel->name }}</p>
                            <p class="mt-1 text-xs text-stone">Application submitted {{ $application->submitted_at?->toDayDateTimeString() ?? 'Not recorded' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-stone">Amount paid</p>
                            <p class="mt-1 text-lg font-bold"><x-money :amount-kobo="$payment->amount_kobo" /> {{ $payment->currency }}</p>
                            <p class="text-sm text-stone">Submitted {{ $payment->created_at->toDayDateTimeString() }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-stone">Transaction reference</p>
                            <p class="mt-1 break-all font-semibold">{{ $payment->reference }}</p>
                            <p class="text-xs text-stone">Provider: {{ $payment->provider }} · {{ $payment->provider_reference }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-stone">Provider verification</p>
                            <p class="mt-1 font-semibold">{{ ($verification['provider_verified'] ?? false) && ($verification['verification_matches'] ?? false) ? 'Verified; details match' : 'Not verified or mismatched' }}</p>
                            <p class="text-xs text-stone">Status: {{ $verification['verified_status'] ?? 'Unavailable' }} · Signature: {{ $payment->providerEvents->last()?->signature_verified ? 'valid' : 'not valid' }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.payments.review', $payment->reference) }}" class="mt-6 grid gap-4 border-t border-warm-border pt-5 md:grid-cols-[200px_minmax(0,1fr)_auto] md:items-end">
                        @csrf
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="decision-{{ $payment->id }}">Decision</label>
                            <select class="form-control" id="decision-{{ $payment->id }}" name="decision" required>
                                <option value="approved">Approve payment</option>
                                <option value="rejected">Reject payment</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="reason-{{ $payment->id }}">Mandatory reason</label>
                            <input class="form-control" id="reason-{{ $payment->id }}" name="reason" minlength="5" maxlength="2000" required>
                        </div>
                        <button class="button button-primary" type="submit">Record decision</button>
                        @error('reason')<p class="text-sm text-red-800 md:col-span-3" role="alert">{{ $message }}</p>@enderror
                    </form>
                </x-card>
            @empty
                <x-empty-state title="No verified payments awaiting review" text="New records appear here only after server-side provider verification." />
            @endforelse
        </div>
        <div class="mt-8">{{ $payments->links() }}</div>
    </div>
</section>
@endsection
