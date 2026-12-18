@extends('layouts.shareholder')

@section('title', 'Application '.$application->reference.' | WAKS SOLAR')

@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[
            ['label' => 'My applications', 'url' => route('applications.index')],
            ['label' => $application->reference],
        ]" />
        <div class="mt-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">{{ $application->reference }}</p>
                <h1 class="mt-3 font-display text-5xl">{{ $application->department->name }}</h1>
            </div>
            <x-status-badge>{{ \App\Enums\ShareholderApplicationStatus::label($application->status) }}</x-status-badge>
        </div>
    </div>
</section>

<section class="py-10 lg:py-14">
    <div class="container-wide grid items-start gap-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(280px,.8fr)]">
        <div class="space-y-8">
            <x-card>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Application snapshot</p>
                <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Applicant</dt>
                        <dd class="mt-1 font-semibold">{{ $application->applicant_name_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Shareholder ID</dt>
                        <dd class="mt-1 font-semibold">{{ $application->shareholder_number_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Shareholder level</dt>
                        <dd class="mt-1 font-semibold">{{ $application->shareholderLevel->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Amount snapshot</dt>
                        <dd class="mt-1 text-lg font-bold"><x-money :amount-kobo="$application->amount_kobo" /></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Submitted</dt>
                        <dd class="mt-1 font-semibold">{{ $application->submitted_at?->toDayDateTimeString() ?? 'Not submitted' }}</dd>
                    </div>
                </dl>
                <x-alert title="Application is not ownership" class="mt-6">
                    Payment and ownership are separate records and review steps. This application alone does not confirm payment or grant ownership.
                </x-alert>
                @if($application->status === \App\Enums\ShareholderApplicationStatus::AWAITING_PAYMENT)
                    <x-alert title="No payment has been recorded" class="mt-4">
                        Wait for official payment instructions. This status does not mean that payment was received or verified.
                    </x-alert>
                @endif
            </x-card>

            <x-card>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Application history</p>
                <h2 class="mt-3 font-display text-3xl">Status updates</h2>
                <ol class="mt-5 space-y-5">
                    @foreach($application->statusHistory as $history)
                        <li class="border-l-2 border-[#B9975B] pl-4">
                            <p class="font-bold">{{ \App\Enums\ShareholderApplicationStatus::label($history->to_status) }}</p>
                            <p class="mt-1 text-xs text-stone">{{ $history->changed_at->toDayDateTimeString() }}</p>
                            @if($history->note)
                                <p class="mt-2 text-sm leading-6 text-stone">{{ $history->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </x-card>

            @if($application->termsAcceptances->isNotEmpty())
                @php($acceptance = $application->termsAcceptances->first())
                <x-card>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Accepted terms</p>
                    <h2 class="mt-3 font-display text-3xl">Version {{ $acceptance->version_snapshot }}</h2>
                    <p class="mt-2 text-xs text-stone">Accepted {{ $acceptance->accepted_at->toDayDateTimeString() }}</p>
                    <div class="mt-5 max-h-[28rem] overflow-y-auto whitespace-pre-line border border-warm-border bg-ivory p-5 text-sm leading-7 text-stone" tabindex="0" aria-label="Terms accepted with this application">
                        {{ $acceptance->content_snapshot }}
                    </div>
                </x-card>
            @endif

            @if($application->paymentTransactions->isNotEmpty())
                <x-card>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Transaction history</p>
                    <h2 class="mt-3 font-display text-3xl">Payments</h2>
                    <div class="mt-5 space-y-6">
                        @foreach($application->paymentTransactions as $payment)
                            @php($paymentStatus = \App\Enums\PaymentTransactionStatus::tryFrom($payment->status))
                            @php($paymentMethod = \App\Enums\PaymentMethod::tryFrom($payment->payment_method))
                            <article class="border-t border-warm-border pt-5">
                                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                    <div>
                                        <p class="text-xs font-semibold text-stone">{{ $payment->reference }}</p>
                                        <p class="mt-1 font-bold"><x-money :amount-kobo="$payment->amount_kobo" /> {{ $payment->currency }}</p>
                                        <p class="mt-1 text-sm text-stone">
                                            {{ $paymentMethod?->label() ?? 'Payment method not specified' }}
                                            · {{ $payment->provider === 'sandbox' ? 'Sandbox provider' : $payment->provider }}
                                        </p>
                                        @if($payment->provider_reference)
                                            <p class="mt-1 break-all text-xs text-stone">Provider reference: {{ $payment->provider_reference }}</p>
                                        @endif
                                    </div>
                                    <x-status-badge>{{ $paymentStatus?->label($payment->provider === 'sandbox') ?? \Illuminate\Support\Str::headline($payment->status) }}</x-status-badge>
                                </div>
                                <p class="mt-3 text-xs text-stone">Transaction date: {{ $payment->created_at->toDayDateTimeString() }}</p>
                                @if($payment->verified_at)
                                    <p class="mt-1 text-xs text-stone">Provider verification recorded: {{ $payment->verified_at->toDayDateTimeString() }}</p>
                                @endif

                                @if($payment->statusHistory->isNotEmpty())
                                    <ol class="mt-4 space-y-3 border-l border-warm-border pl-4">
                                        @foreach($payment->statusHistory as $history)
                                            <li>
                                                <p class="text-sm font-semibold">
                                                    {{ \App\Enums\PaymentTransactionStatus::tryFrom($history->to_status)?->label($payment->provider === 'sandbox') ?? \Illuminate\Support\Str::headline($history->to_status) }}
                                                </p>
                                                <p class="mt-1 text-xs text-stone">{{ $history->changed_at->toDayDateTimeString() }}</p>
                                                @if($history->note)
                                                    <p class="mt-1 text-sm text-stone">{{ $history->note }}</p>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif

                                @if(app()->environment(['local', 'testing']) && config('payments.provider') === 'sandbox' && config('payments.sandbox.enabled') && $payment->provider === 'sandbox' && $payment->status === \App\Enums\PaymentTransactionStatus::PENDING->value)
                                    <div class="mt-5 rounded border border-amber-300 bg-amber-50 p-4">
                                        <p class="text-sm font-bold text-amber-950">Sandbox simulation only</p>
                                        <p class="mt-1 text-sm text-amber-900">These controls create a signed mock event. They do not charge a card, transfer funds or represent real money.</p>
                                        <div class="mt-4 flex flex-wrap gap-3">
                                            @foreach(['successful' => 'Simulate success', 'failed' => 'Simulate failure'] as $outcome => $label)
                                                <form method="POST" action="{{ route('payments.sandbox.simulate', ['payment' => $payment->reference, 'outcome' => $outcome]) }}">
                                                    @csrf
                                                    <button type="submit" class="button button-quiet">{{ $label }}</button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>

        <aside class="space-y-6 lg:sticky lg:top-8">
            @if($application->ownershipRecord)
                @php($issuedCertificate = $application->ownershipRecord->certificates->firstWhere('status', 'issued'))
                <x-card>
                    <h2 class="font-display text-2xl">Ownership certificate</h2>
                    @if($issuedCertificate)
                        <p class="mt-3 text-sm text-stone">Certificate {{ $issuedCertificate->certificate_number }} is issued.</p>
                        <a class="button button-primary mt-5 w-full" href="{{ route('certificates.download', $issuedCertificate) }}">Download your certificate</a>
                    @else
                        <p class="mt-3 text-sm leading-6 text-stone">Ownership is approved. Certificate issuance is pending approved company branding and configuration.</p>
                    @endif
                </x-card>
            @endif
            @if($application->status === \App\Enums\ShareholderApplicationStatus::AWAITING_PAYMENT)
                @php($activePayment = $application->paymentTransactions->contains(fn ($payment) => in_array($payment->status, ['pending', 'successful', 'under_review', 'confirmed'], true)))
                <x-card>
                    <h2 class="font-display text-2xl">Payment options</h2>
                    @if(app()->environment(['local', 'testing']) && config('payments.provider') === 'sandbox' && config('payments.sandbox.enabled'))
                        <p class="mt-3 text-sm leading-6 text-stone">Sandbox only. No live gateway is selected and this will not collect real money.</p>
                        @if(!$activePayment)
                            <form method="POST" action="{{ route('payments.start', $application->reference) }}" class="mt-5">
                                @csrf
                                <button type="submit" class="button button-primary w-full">Start sandbox transaction</button>
                            </form>
                        @else
                            <p class="mt-4 text-sm text-stone">An active transaction already exists. Review it in the transaction history.</p>
                        @endif
                    @else
                        <p class="mt-3 text-sm leading-6 text-stone">Live payment collection is disabled until a provider and required company approvals are selected. No payment has been started.</p>
                    @endif
                    @error('payment')<p class="mt-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </x-card>
            @endif

            @if(in_array($application->status, [
                \App\Enums\ShareholderApplicationStatus::DRAFT,
                \App\Enums\ShareholderApplicationStatus::SUBMITTED,
                \App\Enums\ShareholderApplicationStatus::AWAITING_PAYMENT,
            ], true))
                <x-card>
                    <h2 class="font-display text-2xl">Need to cancel?</h2>
                    <p class="mt-3 text-sm leading-6 text-stone">You can cancel before payment is recorded. Later-stage applications require administrator review.</p>
                    <form method="POST" action="{{ route('applications.cancel', $application->reference) }}" class="mt-5">
                        @csrf
                        <button type="submit" class="button button-quiet w-full">Cancel application</button>
                    </form>
                </x-card>
            @endif
            <a class="button button-quiet w-full" href="{{ route('applications.index') }}">Back to my applications</a>
        </aside>
    </div>
</section>
@endsection
