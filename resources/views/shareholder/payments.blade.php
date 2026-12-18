@extends('layouts.shareholder')
@section('title', 'Payment history | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account activity</p>
    <h1 class="mt-3 font-display text-5xl">Payment history</h1>
    <p class="mt-3 text-stone">Transactions are shown with their recorded provider status. Sandbox events are simulations, not real payments.</p>

    <form method="GET" action="{{ route('shareholder.dashboard.payments') }}" class="mt-6 grid gap-4 border border-warm-border bg-white/60 p-4 sm:grid-cols-[1fr_1fr_220px_auto] sm:items-end">
        <div>
            <label class="mb-2 block text-sm font-bold" for="q">Search transactions</label>
            <input class="form-control" id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, department or level">
        </div>
        <div>
            <label class="mb-2 block text-sm font-bold" for="status">Payment status</label>
            <select class="form-control" id="status" name="status">
                <option value="">All statuses</option>
                @foreach(['pending', 'successful', 'confirmed', 'failed', 'under_review', 'refunded', 'reversed'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str_replace('_', ' ', $status) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-2 block text-sm font-bold" for="department_id">Department</label>
            <select class="form-control" id="department_id" name="department_id">
                <option value="">All departments</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) ($filters['department_id'] ?? '') === (string) $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button-primary" type="submit">Apply filters</button>
    </form>

    <div class="mt-6 card p-0">
        @if($payments->isEmpty())
            <x-empty-state title="No matching transactions" text="Your transactions will appear here after a payment attempt." />
        @else
            <div class="table-shell">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="border-b border-warm-border bg-white/60 text-xs uppercase tracking-wide text-stone">
                        <tr><th class="px-5 py-4">Reference</th><th class="px-5 py-4">Department / level</th><th class="px-5 py-4">Amount</th><th class="px-5 py-4">Method</th><th class="px-5 py-4">Payment date</th><th class="px-5 py-4">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-warm-border">
                        @foreach($payments as $payment)
                            <tr>
                                <td class="px-5 py-4"><a class="font-semibold text-ink underline decoration-warm-border underline-offset-4" href="{{ route('applications.show', $payment->application->reference) }}">{{ $payment->reference }}</a></td>
                                <td class="px-5 py-4"><span class="font-semibold">{{ $payment->application->department->name }}</span><span class="mt-1 block text-xs text-stone">{{ $payment->application->shareholderLevel->name }}</span></td>
                                <td class="px-5 py-4"><x-money :amount-kobo="$payment->amount_kobo" /></td>
                                <td class="px-5 py-4 capitalize">{{ str_replace('_', ' ', $payment->payment_method) }}{{ $payment->provider === 'sandbox' ? ' · sandbox' : '' }}</td>
                                <td class="px-5 py-4 text-stone">{{ ($payment->verified_at ?? $payment->confirmed_at ?? $payment->created_at)?->format('j M Y, g:i a') ?? '—' }}</td>
                                <td class="px-5 py-4"><x-status-badge variant="{{ in_array($payment->status, ['successful', 'confirmed'], true) ? 'gold' : 'neutral' }}">{{ $payment->status === 'confirmed' ? 'Successful / verified' : str_replace('_', ' ', $payment->status) }}</x-status-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($payments->hasPages())
                <div class="border-t border-warm-border px-5 py-4">{{ $payments->links() }}</div>
            @endif
        @endif
    </div>
</section>
@endsection
