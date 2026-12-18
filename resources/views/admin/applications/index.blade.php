@extends('layouts.admin')
@section('title', 'Shareholder applications | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Application operations</p>
    <h1 class="mt-2 font-display text-5xl">Shareholder applications</h1>
    <form method="GET" class="mt-6 grid gap-3 sm:grid-cols-[1fr_260px_auto]">
        <label class="sr-only" for="application-search">Search applications</label>
        <input id="application-search" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, shareholder ID, name or email">
        <label class="sr-only" for="application-status">Application status</label>
        <select id="application-status" class="form-control" name="status"><option value="">All statuses</option>@foreach(['submitted','awaiting_payment','awaiting_admin_review','payment_approved','ownership_pending','ownership_approved','rejected','cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>@endforeach</select>
        <button class="button button-primary" type="submit">Filter</button>
    </form>
    <div class="table-shell mt-6 border border-warm-border bg-white">
        <table class="w-full min-w-[1050px] text-left text-sm">
            <thead class="bg-ivory text-xs uppercase tracking-wide text-stone"><tr><th class="px-4 py-3">Application</th><th class="px-4 py-3">Shareholder</th><th class="px-4 py-3">Department / level</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Payment</th><th class="px-4 py-3">Ownership</th><th class="px-4 py-3">Next action</th></tr></thead>
            <tbody class="divide-y divide-warm-border">
                @forelse($applications as $application)
                    @php($payment = $application->paymentTransactions->first())
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $application->reference }}<span class="block text-xs font-normal text-stone">{{ $application->submitted_at?->format('j M Y') }}</span></td>
                        <td class="px-4 py-3">{{ $application->applicant_name_snapshot }}<span class="block text-xs text-stone">{{ $application->shareholder_number_snapshot }}</span></td>
                        <td class="px-4 py-3">{{ $application->department->name }}<span class="block text-xs text-stone">{{ $application->shareholderLevel->name }}</span></td>
                        <td class="px-4 py-3"><x-money :amount-kobo="$application->amount_kobo" /></td>
                        <td class="px-4 py-3">{{ $payment ? \Illuminate\Support\Str::headline($payment->status).' · '.\Illuminate\Support\Str::headline($payment->reconciliation_status) : 'No payment record' }}</td>
                        <td class="px-4 py-3">{{ $application->ownershipRecord ? \Illuminate\Support\Str::headline($application->ownershipRecord->status) : 'Not approved' }}</td>
                        <td class="px-4 py-3">
                            @if($application->status === 'awaiting_admin_review' && $payment && auth()->user()->can('review-payments'))
                                <a class="font-semibold text-[#806840] underline underline-offset-4" href="{{ route('admin.payment-reviews.index') }}">Review payment</a>
                            @elseif($application->status === 'ownership_pending' && auth()->user()->can('review-ownership'))
                                <a class="font-semibold text-[#806840] underline underline-offset-4" href="{{ route('admin.ownership-reviews.index') }}">Review ownership</a>
                            @else
                                <span class="text-xs text-stone">{{ \Illuminate\Support\Str::headline($application->status) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-stone">No applications match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $applications->links() }}</div>
</section>
@endsection
