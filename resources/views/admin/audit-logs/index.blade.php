@extends('layouts.admin')
@section('title', 'Audit logs | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Append-only activity records</p>
    <h1 class="mt-2 font-display text-5xl">Audit log</h1>
    <form method="GET" class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_180px_180px_auto]">
        <label class="sr-only" for="event-filter">Filter event</label><input class="form-control" id="event-filter" name="event" value="{{ $filters['event'] ?? '' }}" placeholder="Event name">
        <label class="sr-only" for="from-filter">From date</label><input class="form-control" id="from-filter" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        <label class="sr-only" for="to-filter">To date</label><input class="form-control" id="to-filter" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        <button class="button button-primary" type="submit">Filter</button>
    </form>
    <div class="table-shell mt-6 border border-warm-border bg-white">
        <table class="w-full min-w-[980px] text-left text-xs">
            <thead class="bg-ivory uppercase tracking-wide text-stone"><tr><th class="px-4 py-3">Timestamp</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Actor</th><th class="px-4 py-3">Record</th><th class="px-4 py-3">Source IP</th><th class="px-4 py-3">Metadata</th></tr></thead>
            <tbody class="divide-y divide-warm-border">
                @forelse($logs as $log)
                    <tr class="align-top"><td class="whitespace-nowrap px-4 py-3">{{ $log->occurred_at?->format('j M Y, H:i:s') }}</td><td class="px-4 py-3 font-semibold">{{ $log->event }}</td><td class="px-4 py-3">{{ $log->actor?->name ?? 'System / former user' }}</td><td class="px-4 py-3">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td><td class="px-4 py-3">{{ $log->ip_address ?? '—' }}</td><td class="max-w-sm whitespace-pre-wrap break-words px-4 py-3 text-stone">{{ json_encode($log->metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-stone">No audit records match the selected range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $logs->links() }}</div>
    <p class="mt-4 text-xs leading-5 text-stone">Audit records are append-only in the application model. Ordinary update and delete operations are rejected.</p>
</section>
@endsection
