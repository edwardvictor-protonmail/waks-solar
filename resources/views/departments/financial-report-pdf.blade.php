<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px; }
        body { color: #20201D; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        h1 { color: #11110F; font-size: 22px; margin: 0 0 6px; }
        h2 { color: #806840; font-size: 12px; margin: 18px 0 8px; }
        p { color: #77736B; margin: 4px 0; }
        .metrics { border-collapse: collapse; margin-top: 16px; width: 100%; }
        .metrics td { border: 1px solid #E7E1D6; padding: 8px; width: 25%; }
        .metrics strong { display: block; color: #806840; font-size: 8px; margin-bottom: 5px; text-transform: uppercase; }
        table.entries { border-collapse: collapse; width: 100%; }
        .entries th, .entries td { border-bottom: 1px solid #E7E1D6; padding: 6px 5px; text-align: left; vertical-align: top; }
        .entries th { background: #F7F5F0; color: #77736B; font-size: 8px; }
        .amount { text-align: right !important; white-space: nowrap; }
        .note { border-left: 2px solid #B9975B; margin-top: 14px; padding-left: 8px; }
    </style>
</head>
<body>
    <p>WAKS SOLAR · DEPARTMENT FINANCIAL REPORT</p>
    <h1>{{ $department->name }}</h1>
    <p>{{ \Illuminate\Support\Str::headline($period) }} · {{ $from->format('j M Y') }} to {{ $to->format('j M Y') }}</p>

    <table class="metrics">
        <tr>
            <td><strong>Department income</strong>@if($totals['approved_entry_count'] > 0)<x-money :amount-kobo="$totals['income_kobo']" />@else No approved records @endif</td>
            <td><strong>Department expenses</strong>@if($totals['approved_entry_count'] > 0)<x-money :amount-kobo="$totals['expenses_kobo']" />@else No approved records @endif</td>
            <td><strong>Operating costs</strong>@if($totals['approved_entry_count'] > 0)<x-money :amount-kobo="$totals['operating_costs_kobo']" />@else No approved records @endif</td>
            <td><strong>Reconciled balance</strong>@if($totals['approved_entry_count'] > 0)<x-money :amount-kobo="$totals['reconciled_balance_kobo']" />@else No approved records @endif</td>
        </tr>
    </table>

    <div class="note"><p>Only approved NGN ledger records with an effective date in the selected period are included. Reversals are reflected as adjustments. Shareholder contribution payments are reported separately and are not double-counted as department income.</p></div>

    <h2>Approved ledger entries ({{ number_format($totals['approved_entry_count']) }})</h2>
    <table class="entries">
        <thead><tr><th>Date</th><th>Reference</th><th>Type / category</th><th>Description</th><th>Direction</th><th class="amount">Amount (NGN)</th><th>Reversal of</th></tr></thead>
        <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $entry->effective_at?->format('Y-m-d') }}</td>
                    <td>{{ $entry->reference }}</td>
                    <td>{{ str_replace('_', ' ', $entry->entry_type) }}<br>{{ $entry->income?->income_category ?? $entry->expense?->expense_category ?? $entry->operatingCost?->cost_category ?? ($entry->reversalOf ? 'Reversal' : '') }}</td>
                    <td>{{ $entry->description }}</td>
                    <td>{{ $entry->direction }}</td>
                    <td class="amount"><x-money :amount-kobo="$entry->amount_kobo" /></td>
                    <td>{{ $entry->reversalOf?->reference ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No approved records for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
