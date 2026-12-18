@extends('layouts.shareholder')
@section('title', 'Shareholder overview | WAKS SOLAR')
@section('content')
<section>
    <x-private-page-heading
        eyebrow="Private shareholder account"
        title="Welcome, {{ $profile->user->name }}"
        description="Shareholder ID {{ $profile->shareholder_number }}"
    >
        <x-slot:actions>
            <a class="button button-secondary" href="{{ route('profile.show') }}">Account settings</a>
        </x-slot:actions>
    </x-private-page-heading>

    @if(session('status') === 'notification-read')
        <x-alert class="mt-6">Notification marked as read.</x-alert>
    @endif

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-card>
            <p class="text-sm font-semibold text-stone">Total invested / verified contribution</p>
            <p class="mt-3 font-display text-3xl"><x-money :amount-kobo="$verifiedContributionKobo" /></p>
            <p class="mt-2 text-xs leading-5 text-stone">Provider-verified and reconciled successful payments only.</p>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Total approved ownership</p>
            <p class="mt-3 font-display text-3xl"><x-money :amount-kobo="$approvedOwnershipContributionKobo" /></p>
            <p class="mt-2 text-xs leading-5 text-stone">Contribution recorded on approved ownership records; this is not a company valuation.</p>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Approved ownership records</p>
            <p class="mt-3 font-display text-3xl">{{ number_format($approvedOwnershipCount) }} {{ \Illuminate\Support\Str::plural('record', $approvedOwnershipCount) }}</p>
            <p class="mt-2 text-xs leading-5 text-stone">Units and interests are shown per department and are not combined.</p>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Departments joined</p>
            <p class="mt-3 font-display text-3xl">{{ number_format($departmentCount) }}</p>
            <a class="mt-2 inline-flex text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('shareholder.dashboard.departments') }}">View my departments</a>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Pending applications</p>
            <p class="mt-3 font-display text-3xl">{{ number_format($pendingApplications) }}</p>
            <a class="mt-2 inline-flex text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('applications.index') }}">Review application statuses</a>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Approved applications</p>
            <p class="mt-3 font-display text-3xl">{{ number_format($approvedApplications) }}</p>
            <p class="mt-2 text-xs leading-5 text-stone">Ownership-approved applications only.</p>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Account verification</p>
            <p class="mt-3 font-display text-2xl capitalize">{{ str_replace('_', ' ', $profile->status) }}</p>
            <p class="mt-2 text-xs leading-5 text-stone">Identity: {{ str_replace('_', ' ', $identityStatus) }} · face: {{ str_replace('_', ' ', $faceVerificationStatus) }} · email {{ !config('auth.email_verification_required') ? 'disabled for preview' : ($profile->user->hasVerifiedEmail() ? 'verified' : 'pending') }} · phone {{ $profile->phone_verified_at ? 'verified' : 'pending' }}</p>
            <a class="mt-2 inline-flex text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('profile.identity') }}">View verification details</a>
        </x-card>
    </div>

    <div class="mt-10 grid gap-8 xl:grid-cols-[1.2fr_.8fr]">
        <section>
            <div class="mb-4 flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account activity</p>
                    <h2 class="mt-2 font-display text-3xl">Recent transactions</h2>
                </div>
                <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('shareholder.dashboard.payments') }}">All payments</a>
            </div>
            <x-card class="p-0">
                @if($recentPayments->isEmpty())
                    <x-empty-state title="No transactions yet" text="Your payment history will appear here when an application has a transaction." />
                @else
                    <div class="table-shell">
                        <table class="w-full min-w-[560px] text-left text-sm">
                            <thead class="border-b border-warm-border bg-white/60 text-xs uppercase tracking-wide text-stone">
                                <tr><th class="px-5 py-4">Department</th><th class="px-5 py-4">Amount</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Date</th></tr>
                            </thead>
                            <tbody class="divide-y divide-warm-border">
                                @foreach($recentPayments as $payment)
                                    <tr>
                                        <td class="px-5 py-4">
                                            <a class="font-semibold text-ink underline decoration-warm-border underline-offset-4" href="{{ route('applications.show', $payment->application->reference) }}">{{ $payment->application->department->name }}</a>
                                            <p class="mt-1 text-xs text-stone">{{ $payment->reference }}</p>
                                        </td>
                                        <td class="px-5 py-4"><x-money :amount-kobo="$payment->amount_kobo" /></td>
                                        <td class="px-5 py-4"><x-status-badge>{{ str_replace('_', ' ', $payment->status) }}{{ $payment->provider === 'sandbox' ? ' · sandbox' : '' }}</x-status-badge></td>
                                        <td class="px-5 py-4 text-stone">{{ ($payment->verified_at ?? $payment->confirmed_at ?? $payment->created_at)?->format('j M Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </section>

        <section>
            <div class="mb-4 flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account updates</p>
                    <h2 class="mt-2 font-display text-3xl">Recent notifications</h2>
                </div>
                <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('shareholder.dashboard.notifications') }}">All updates</a>
            </div>
            <x-card>
                @if($recentNotifications->isEmpty())
                    <x-empty-state title="You’re all caught up" text="Relevant account and application notifications will appear here." />
                @else
                    <ul class="divide-y divide-warm-border">
                        @foreach($recentNotifications as $notification)
                            <li class="flex items-start gap-3 py-4 first:pt-0 last:pb-0">
                                <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $notification->read_at ? 'bg-warm-border' : 'bg-gold' }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ data_get($notification->data, 'title', 'Account update') }}</p>
                                    <p class="mt-1 line-clamp-2 text-sm leading-6 text-stone">{{ data_get($notification->data, 'message', data_get($notification->data, 'body', 'There is an update for your shareholder account.')) }}</p>
                                    <p class="mt-2 text-xs text-stone">{{ $notification->created_at?->diffForHumans() }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </section>
    </div>

    <section class="mt-10">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Your account</p>
        <h2 class="mt-2 font-display text-3xl">Quick access</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a class="card p-5 text-ink no-underline transition hover:border-gold" href="{{ route('shareholder.dashboard.certificates') }}"><span class="block font-semibold">Certificates</span><span class="mt-2 block text-sm text-stone">View issued certificate records and downloads.</span></a>
            <a class="card p-5 text-ink no-underline transition hover:border-gold" href="{{ route('shareholder.dashboard.distributions') }}"><span class="block font-semibold">Distributions</span><span class="mt-2 block text-sm text-stone">Review approved department distribution records.</span></a>
            <a class="card p-5 text-ink no-underline transition hover:border-gold" href="{{ route('applications.index') }}"><span class="block font-semibold">Applications</span><span class="mt-2 block text-sm text-stone">Follow each department application and its status history.</span></a>
            <a class="card p-5 text-ink no-underline transition hover:border-gold" href="{{ route('profile.show') }}"><span class="block font-semibold">Security & profile</span><span class="mt-2 block text-sm text-stone">Update contact information, password and transaction PIN.</span></a>
        </div>
    </section>
</section>
@endsection
