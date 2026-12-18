@extends('layouts.department-dashboard')

@section('title', $department->name.' department dashboard | WAKS SOLAR')
@section('content')
<section>
    <x-private-page-heading
        eyebrow="Independent department dashboard"
        title="{{ $department->name }}"
        description="Department status: {{ \Illuminate\Support\Str::headline($department->status) }}"
    >
        <x-slot:actions>
            <a class="button button-secondary" href="{{ route('departments.dashboard.shareholders', $department->slug) }}">View shareholder records</a>
            <a class="button button-secondary" href="{{ route('departments.dashboard.financial-entries', $department->slug) }}">Manage financial records</a>
            <a class="button button-secondary" href="{{ route('departments.dashboard.reports', $department->slug) }}">View financial reports</a>
        </x-slot:actions>
    </x-private-page-heading>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-card>
            <p class="text-sm font-semibold text-stone">Shareholder registrations</p>
            <p class="mt-3 font-display text-3xl">{{ number_format($registrations) }}</p>
            <p class="mt-2 text-xs leading-5 text-stone">Distinct profiles with a non-cancelled, non-rejected submitted application.</p>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Verified contributions</p>
            <p class="mt-3 font-display text-3xl"><x-money :amount-kobo="$verifiedContributionsKobo" /></p>
            <p class="mt-2 text-xs leading-5 text-stone">Provider verified and administrator reconciled successful payments only.</p>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Approved ownership units</p>
            <p class="mt-3 font-display text-3xl">{{ $ownershipUnits ?? 'Not recorded' }}</p>
            <p class="mt-2 text-xs leading-5 text-stone">Shown only when official approved records provide units for every approved allocation.</p>
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Official funding target</p>
            @if($fundingTargetKobo !== null && $fundingTargetKobo > 0)
                <p class="mt-3 font-display text-3xl"><x-money :amount-kobo="$fundingTargetKobo" /></p>
                <p class="mt-2 text-xs leading-5 text-stone">Target supplied in the department's approved settings.</p>
            @else
                <p class="mt-3 font-display text-2xl">Not published</p>
                <p class="mt-2 text-xs leading-5 text-stone">No funding target has been officially supplied.</p>
            @endif
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Funding progress</p>
            @if($fundingProgress !== null)
                <p class="mt-3 font-display text-3xl">{{ number_format($fundingProgress, 1) }}%</p>
                <div class="mt-3 h-2 overflow-hidden bg-warm-border" role="progressbar" aria-label="Verified contributions against funding target" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $fundingProgress) }}">
                    <div class="h-full bg-gold" style="width: {{ min(100, $fundingProgress) }}%"></div>
                </div>
                <p class="mt-2 text-xs leading-5 text-stone"><x-money :amount-kobo="$verifiedContributionsKobo" /> verified against <x-money :amount-kobo="$fundingTargetKobo" /> target.</p>
            @else
                <p class="mt-3 font-display text-2xl">Unavailable</p>
                <p class="mt-2 text-xs leading-5 text-stone">Progress is not calculated without an official funding target.</p>
            @endif
        </x-card>
        <x-card>
            <p class="text-sm font-semibold text-stone">Reconciled financial balance</p>
            @if($financialSummary['approved_entry_count'] > 0)
                <p class="mt-3 font-display text-3xl"><x-money :amount-kobo="$financialSummary['reconciled_balance_kobo']" /></p>
                <p class="mt-2 text-xs leading-5 text-stone">Approved ledger entries after approved reversals.</p>
            @else
                <p class="mt-3 font-display text-2xl">No reconciled entries</p>
                <p class="mt-2 text-xs leading-5 text-stone">No approved financial records are available for this department.</p>
            @endif
        </x-card>
    </div>

    <section class="mt-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Approved ledger</p>
                <h2 class="mt-2 font-display text-3xl">Financial summary</h2>
            </div>
            <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('departments.dashboard.reports', $department->slug) }}">Reports and exports</a>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['label' => 'Department income', 'amount' => $financialSummary['income_kobo']],
                ['label' => 'Department expenses', 'amount' => $financialSummary['expenses_kobo']],
                ['label' => 'Operating costs', 'amount' => $financialSummary['operating_costs_kobo']],
                ['label' => 'Reconciled balance', 'amount' => $financialSummary['reconciled_balance_kobo']],
            ] as $metric)
                <x-card>
                    <p class="text-sm font-semibold text-stone">{{ $metric['label'] }}</p>
                    @if($financialSummary['approved_entry_count'] > 0)
                        <p class="mt-3 font-display text-2xl"><x-money :amount-kobo="$metric['amount']" /></p>
                    @else
                        <p class="mt-3 font-display text-xl">No approved records</p>
                    @endif
                </x-card>
            @endforeach
        </div>
    </section>

    @php
        $hasFinancialTrend = collect($financialTrend['income'])->sum() !== 0
            || collect($financialTrend['expenses'])->sum() !== 0
            || collect($financialTrend['operating_costs'])->sum() !== 0;
    @endphp
    @if($hasFinancialTrend)
        <section class="mt-10">
            <h2 class="font-display text-3xl">Financial trend · last 12 months</h2>
            <div class="mt-4 grid gap-6 xl:grid-cols-[1.4fr_.6fr]">
                <x-card>
                    <canvas
                        data-financial-chart="{{ json_encode($financialTrend, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                        aria-label="Monthly department income, expenses and operating costs in Nigerian naira"
                        role="img"></canvas>
                </x-card>
                <x-card>
                    <h3 class="font-display text-xl">Monthly figures</h3>
                    <div class="table-shell mt-3 max-h-80">
                        <table class="w-full text-left text-xs">
                            <thead><tr class="border-b border-warm-border text-stone"><th class="py-2">Month</th><th class="py-2">Income</th><th class="py-2">Costs</th></tr></thead>
                            <tbody>
                                @foreach($financialTrend['labels'] as $index => $label)
                                    <tr class="border-b border-warm-border/70">
                                        <th class="py-2 pr-2 font-medium">{{ $label }}</th>
                                        <td class="py-2 pr-2"><x-money :amount-kobo="$financialTrend['income'][$index]" /></td>
                                        <td class="py-2"><x-money :amount-kobo="$financialTrend['expenses'][$index] + $financialTrend['operating_costs'][$index]" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>
        </section>
    @endif

    <div class="mt-10 grid gap-8 xl:grid-cols-2">
        <section>
            <div class="flex items-end justify-between gap-3">
                <h2 class="font-display text-3xl">Recent financial records</h2>
                <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('departments.dashboard.financial-entries', $department->slug) }}">All records</a>
            </div>
            <x-card class="mt-4 p-0">
                @if($financialEntries->isEmpty())
                    <x-empty-state title="No financial records" text="Records will appear after a department manager submits an entry." />
                @else
                    <div class="table-shell">
                        <table class="w-full min-w-[560px] text-left text-sm">
                            <thead class="border-b border-warm-border text-xs uppercase tracking-wide text-stone"><tr><th class="px-4 py-3">Reference</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Status</th></tr></thead>
                            <tbody class="divide-y divide-warm-border">
                                @foreach($financialEntries as $entry)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold">{{ $entry->reference }}<span class="mt-1 block text-xs font-normal text-stone">{{ $entry->effective_at?->format('j M Y') ?? 'Date not set' }}</span></td>
                                        <td class="px-4 py-3">{{ str_replace('_', ' ', $entry->entry_type) }}</td>
                                        <td class="px-4 py-3"><x-money :amount-kobo="$entry->amount_kobo" /></td>
                                        <td class="px-4 py-3"><x-status-badge variant="{{ $entry->status === 'approved' ? 'gold' : 'neutral' }}">{{ $entry->status }}</x-status-badge></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </section>

        <section>
            <div class="flex items-end justify-between gap-3">
                <h2 class="font-display text-3xl">Financial reports</h2>
                <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('departments.dashboard.reports', $department->slug) }}">Generate report</a>
            </div>
            <x-card class="mt-4">
                @if($financialReports->isEmpty())
                    <x-empty-state title="No report publications" text="Generated reports are available from the financial reports page. Official publications will appear here when recorded." />
                @else
                    <ul class="divide-y divide-warm-border">
                        @foreach($financialReports as $report)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div><p class="font-semibold">{{ $report->title }}</p><p class="mt-1 text-xs text-stone">{{ $report->period_start->format('j M Y') }} – {{ $report->period_end->format('j M Y') }} · {{ $report->status }}</p></div>
                                <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('departments.dashboard.publication', ['department' => $department->slug, 'report' => $report]) }}">Download</a>
                            </li>
                        @endforeach
                    </ul>
                    @if($financialReports->hasPages())<div class="mt-4">{{ $financialReports->links() }}</div>@endif
                @endif
            </x-card>
        </section>
    </div>

    <div class="mt-10 grid gap-8 xl:grid-cols-2">
        <section>
            <h2 class="font-display text-3xl">Approved distributions</h2>
            <x-card class="mt-4">
                @php($approvedDistributions = $distributions->where('status', 'approved')->whereNotNull('approved_at'))
                @if($approvedDistributions->isEmpty())
                    <x-empty-state title="No approved distributions" text="No department distribution record has been approved under an official policy." />
                @else
                    <ul class="divide-y divide-warm-border">
                        @foreach($approvedDistributions as $distribution)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <div class="flex justify-between gap-4"><span class="font-semibold">{{ $distribution->reference }}</span><span class="text-sm"><x-money :amount-kobo="$distribution->financialEntry->amount_kobo" /></span></div>
                                <p class="mt-1 text-xs text-stone">Policy v{{ $distribution->policy?->version ?? '—' }} · approved {{ $distribution->approved_at?->format('j M Y') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="mt-4 border-t border-warm-border pt-3 text-xs leading-5 text-stone">A department-level distribution record is not an individual shareholder entitlement or return calculation.</p>
            </x-card>
            <p class="mt-3 text-sm text-stone">
                @if($currentPolicy)
                    Current approved policy: v{{ $currentPolicy->version }} — {{ $currentPolicy->title }}.
                @else
                    No currently effective distribution policy is approved; new distributions are disabled.
                @endif
            </p>
            <a class="mt-2 inline-flex text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('departments.dashboard.distribution-policies', $department->slug) }}">View policy history</a>
        </section>

        <section>
            <h2 class="font-display text-3xl">Development progress</h2>
            <x-card class="mt-4">
                @if($developmentUpdates->isEmpty())
                    <x-empty-state title="No approved updates published" text="Only approved, officially published department development updates appear here." />
                @else
                    <ul class="divide-y divide-warm-border">
                        @foreach($developmentUpdates as $update)
                            <li class="py-4 first:pt-0 last:pb-0">
                                <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $update->published_at->format('j M Y') }}</p>
                                <h3 class="mt-1 font-semibold">{{ $update->title }}</h3>
                                <p class="mt-2 text-sm leading-6 text-stone">{{ $update->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </section>
    </div>
</section>
@endsection
