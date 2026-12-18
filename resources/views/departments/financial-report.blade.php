@extends('layouts.department-dashboard')

@section('title', 'Financial report | '.$department->name.' | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Department finance</p>
    <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-5xl">Financial report</h1>
            <p class="mt-2 text-sm text-stone">{{ $department->name }} · {{ $from->format('j M Y') }} – {{ $to->format('j M Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="button button-secondary" href="{{ route('departments.dashboard.reports.csv', array_merge(['department' => $department->slug], request()->query())) }}">Export spreadsheet (CSV)</a>
            <a class="button button-primary" href="{{ route('departments.dashboard.reports.pdf', array_merge(['department' => $department->slug], request()->query())) }}">Download PDF</a>
        </div>
    </div>

    <form method="GET" action="{{ route('departments.dashboard.reports', $department->slug) }}" class="mt-6 grid gap-4 border border-warm-border bg-white/60 p-4 sm:grid-cols-2 xl:grid-cols-4 xl:items-end">
        <div>
            <label class="mb-2 block text-sm font-bold" for="period">Report period</label>
            <select class="form-control" id="period" name="period">
                @foreach(['daily' => 'Daily', 'monthly' => 'Monthly', 'annual' => 'Annual', 'custom' => 'Custom range'] as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-2 block text-sm font-bold" for="date">Date within period</label>
            <input class="form-control" id="date" name="date" type="date" value="{{ $filters['date'] ?? now()->toDateString() }}">
        </div>
        <div>
            <label class="mb-2 block text-sm font-bold" for="from">Custom start</label>
            <input class="form-control" id="from" name="from" type="date" value="{{ $filters['from'] }}">
            @error('from')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-2 block text-sm font-bold" for="to">Custom end</label>
            <div class="flex gap-2">
                <input class="form-control" id="to" name="to" type="date" value="{{ $filters['to'] }}">
                <button class="button button-primary" type="submit">Run</button>
            </div>
            @error('to')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
    </form>

    <x-card class="mt-6">
        <h2 class="font-display text-2xl">Submit an official report for publication review</h2>
        <p class="mt-2 text-sm leading-6 text-stone">A generated report is stored privately and remains draft/pending review until an authorized company administrator approves publication.</p>
        <form method="POST" action="{{ route('departments.dashboard.reports.store', $department->slug) }}" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
            @csrf
            <div class="xl:col-span-2">
                <label class="mb-2 block text-sm font-bold" for="report-title">Report title</label>
                <input class="form-control" id="report-title" name="title" value="{{ old('title') }}" maxlength="180" required>
            </div>
            <div>
                <label class="mb-2 block text-sm font-bold" for="report-period">Period</label>
                <select class="form-control" id="report-period" name="period" required>
                    @foreach(['daily' => 'Daily', 'monthly' => 'Monthly', 'annual' => 'Annual', 'custom' => 'Custom range'] as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-bold" for="report-date">Date in period</label>
                <input class="form-control" id="report-date" name="date" type="date" value="{{ $filters['date'] ?? now()->toDateString() }}">
            </div>
            <button class="button button-primary" type="submit">Submit report</button>
            <div>
                <label class="mb-2 block text-sm font-bold" for="report-from">Custom start</label>
                <input class="form-control" id="report-from" name="from" type="date" value="{{ $filters['from'] }}">
            </div>
            <div>
                <label class="mb-2 block text-sm font-bold" for="report-to">Custom end</label>
                <input class="form-control" id="report-to" name="to" type="date" value="{{ $filters['to'] }}">
            </div>
            @error('title')<p class="text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            @error('period')<p class="text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            @error('from')<p class="text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            @error('to')<p class="text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        </form>
    </x-card>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label' => 'Income', 'amount' => $totals['income_kobo']],
            ['label' => 'Expenses', 'amount' => $totals['expenses_kobo']],
            ['label' => 'Operating costs', 'amount' => $totals['operating_costs_kobo']],
            ['label' => 'Reconciled balance', 'amount' => $totals['reconciled_balance_kobo']],
        ] as $metric)
            <x-card>
                <p class="text-sm font-semibold text-stone">{{ $metric['label'] }}</p>
                @if($totals['approved_entry_count'] > 0)
                    <p class="mt-3 font-display text-2xl"><x-money :amount-kobo="$metric['amount']" /></p>
                @else
                    <p class="mt-3 font-display text-xl">No approved records</p>
                @endif
            </x-card>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-stone">Summary includes only approved NGN ledger entries with an effective date in this period. Reversals are applied as signed adjustments.</p>

    <section class="mt-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="font-display text-3xl">Approved ledger entries</h2>
            <span class="text-sm text-stone">{{ number_format($totals['approved_entry_count']) }} entries</span>
        </div>
        <div class="mt-4 card p-0">
            @if($entries->isEmpty())
                <x-empty-state title="No approved records for this period" text="Draft, pending and rejected entries are excluded from reconciled reports." />
            @else
                <div class="table-shell">
                    <table class="w-full min-w-[840px] text-left text-sm">
                        <thead class="border-b border-warm-border bg-white/60 text-xs uppercase tracking-wide text-stone">
                            <tr><th class="px-4 py-4">Date / reference</th><th class="px-4 py-4">Type / category</th><th class="px-4 py-4">Description</th><th class="px-4 py-4">Direction</th><th class="px-4 py-4">Amount</th><th class="px-4 py-4">Reversal of</th></tr>
                        </thead>
                        <tbody class="divide-y divide-warm-border">
                            @foreach($entries as $entry)
                                <tr>
                                    <td class="px-4 py-4"><span class="font-semibold">{{ $entry->effective_at?->format('j M Y') }}</span><span class="mt-1 block text-xs text-stone">{{ $entry->reference }}</span></td>
                                    <td class="px-4 py-4">{{ str_replace('_', ' ', $entry->entry_type) }}<span class="mt-1 block text-xs text-stone">{{ $entry->income?->income_category ?? $entry->expense?->expense_category ?? $entry->operatingCost?->cost_category ?? ($entry->reversalOf ? 'Reversal · '.str_replace('_', ' ', $entry->reversalOf->entry_type) : '—') }}</span></td>
                                    <td class="max-w-sm px-4 py-4">{{ $entry->description }}</td>
                                    <td class="px-4 py-4 capitalize">{{ $entry->direction }}</td>
                                    <td class="px-4 py-4"><x-money :amount-kobo="$entry->amount_kobo" /></td>
                                    <td class="px-4 py-4 text-stone">{{ $entry->reversalOf?->reference ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($entries->hasPages())
                    <div class="border-t border-warm-border px-5 py-4">{{ $entries->links() }}</div>
                @endif
            @endif
        </div>
    </section>
</section>
@endsection
