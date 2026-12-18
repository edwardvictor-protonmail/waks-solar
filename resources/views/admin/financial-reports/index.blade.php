@extends('layouts.admin')
@section('title', 'Financial reports | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Financial transparency</p>
    <h1 class="mt-2 font-display text-5xl">Financial report publications</h1>
    <p class="mt-3 max-w-3xl text-sm leading-6 text-stone">Only publish after checking the stored report contents and approval basis. Publication makes the department-specific document publicly downloadable.</p>
    <div class="mt-6 space-y-3">
        @forelse($reports as $report)
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $report->department->name }} · {{ $report->period_start->format('j M Y') }} – {{ $report->period_end->format('j M Y') }}</p><h2 class="mt-1 font-display text-2xl">{{ $report->title }}</h2><p class="mt-1 text-xs text-stone">Current status: {{ \Illuminate\Support\Str::headline($report->status) }} · submitted by {{ $report->publisher?->name ?? 'Department administrator' }}</p></div>
                    <x-status-badge>{{ \Illuminate\Support\Str::headline($report->status) }}</x-status-badge>
                </div>
                @if($report->status === 'published')
                    <a class="mt-4 inline-flex text-sm font-bold text-[#806840] underline underline-offset-4" href="{{ route('departments.reports.download', ['department' => $report->department->slug, 'report' => $report]) }}">View published report</a>
                    <form method="POST" action="{{ route('admin.financial-reports.unpublish', $report) }}" class="mt-4 border-t border-warm-border pt-3" onsubmit="return confirm('Withdraw this public report?')">@csrf<label class="mb-2 block text-xs font-bold" for="withdraw-reason-{{ $report->id }}">Reason to withdraw</label><textarea class="form-control mb-2" id="withdraw-reason-{{ $report->id }}" name="reason" minlength="10" maxlength="2000" required></textarea><button class="text-sm font-bold text-red-800 underline" type="submit">Withdraw report</button></form>
                @elseif(in_array($report->status, ['draft', 'pending_review'], true))
                    <form method="POST" action="{{ route('admin.financial-reports.publish', $report) }}" class="mt-4 grid gap-3 border-t border-warm-border pt-4 sm:grid-cols-[1fr_auto]" onsubmit="return confirm('Confirm public publication of this report?')">@csrf<label class="text-sm font-bold" for="reason-{{ $report->id }}">Reason for approving publication<textarea class="form-control mt-2" id="reason-{{ $report->id }}" name="reason" minlength="10" maxlength="2000" required></textarea></label><button class="button button-primary self-end" type="submit">Approve & publish</button></form>
                @endif
                @if($report->statusHistory->isNotEmpty())
                    <details class="mt-4 border-t border-warm-border pt-3"><summary class="cursor-pointer text-sm font-semibold">Publication history</summary><ul class="mt-2 space-y-2 text-xs text-stone">@foreach($report->statusHistory as $history)<li>{{ $history->changed_at->format('j M Y, H:i') }} · {{ $history->from_status }} → {{ $history->to_status }} by {{ $history->actor?->name ?? 'Former administrator' }} · {{ $history->reason }}</li>@endforeach</ul></details>
                @endif
            </x-card>
        @empty
            <x-empty-state title="No financial reports" text="Department report publications will appear here for administrative review." />
        @endforelse
    </div>
    <div class="mt-5">{{ $reports->links() }}</div>
</section>
@endsection
