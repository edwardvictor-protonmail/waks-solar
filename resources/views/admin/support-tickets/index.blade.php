@extends('layouts.admin')
@section('title', 'Complaints and support | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Shareholder support</p>
    <h1 class="mt-2 font-display text-5xl">Complaints & support tickets</h1>
    <form method="GET" class="mt-6 grid gap-3 sm:grid-cols-[1fr_230px_auto]"><label class="sr-only" for="ticket-search">Search tickets</label><input id="ticket-search" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, subject, name or email"><label class="sr-only" for="ticket-status">Ticket status</label><select class="form-control" id="ticket-status" name="status"><option value="">All statuses</option>@foreach(['open','in_progress','waiting_on_shareholder','resolved','closed'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>@endforeach</select><button class="button button-primary" type="submit">Filter</button></form>
    <div class="mt-6 space-y-4">
        @forelse($tickets as $ticket)
            <x-card>
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $ticket->reference }} · {{ $ticket->category ?? 'Support' }}</p><h2 class="mt-1 font-display text-2xl">{{ $ticket->subject }}</h2><p class="mt-1 text-sm text-stone">{{ $ticket->user?->name ?? 'Account unavailable' }} · {{ $ticket->user?->email ?? '' }} @if($ticket->department) · {{ $ticket->department->name }} @endif</p><p class="mt-1 text-xs text-stone">{{ $ticket->messages_count ?? $ticket->messages()->count() }} message(s) · {{ $ticket->created_at->format('j M Y') }} · assigned to {{ $ticket->assignee?->name ?? 'Unassigned' }}</p></div>
                    <x-status-badge>{{ \Illuminate\Support\Str::headline($ticket->status) }}</x-status-badge>
                </div>
                <details class="mt-4"><summary class="cursor-pointer text-sm font-semibold">Review conversation and update ticket</summary>
                    <div class="mt-3 space-y-3">
                        @foreach($ticket->messages()->with(['user:id,name', 'attachments'])->orderBy('created_at')->get() as $message)
                            <div class="border-l-2 {{ $message->is_internal ? 'border-stone bg-stone/5' : 'border-[#B9975B] bg-ivory' }} p-3">
                                <p class="text-xs font-bold">{{ $message->user?->name ?? 'Support' }} · {{ $message->created_at->format('j M Y, H:i') }} @if($message->is_internal)<span class="ml-2 text-red-800">Internal note</span>@endif</p>
                                <p class="mt-2 whitespace-pre-wrap text-sm">{{ $message->body }}</p>
                                @if($message->attachments->isNotEmpty())
                                    <ul class="mt-2 space-y-1">@foreach($message->attachments as $attachment)<li><a class="text-xs font-semibold text-[#806840] underline" href="{{ route('support.attachments.download', $attachment) }}">{{ $attachment->original_name }}</a></li>@endforeach</ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.support-tickets.update', $ticket) }}" class="mt-4 grid gap-3 border-t border-warm-border pt-4 sm:grid-cols-2 xl:grid-cols-4">
                        @csrf @method('PUT')
                        <div><label class="mb-1 block text-xs font-bold" for="status-{{ $ticket->id }}">Status</label><select class="form-control" id="status-{{ $ticket->id }}" name="status">@foreach(['open','in_progress','waiting_on_shareholder','resolved','closed'] as $status)<option value="{{ $status }}" @selected($ticket->status === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>@endforeach</select></div>
                        <div><label class="mb-1 block text-xs font-bold" for="priority-{{ $ticket->id }}">Priority</label><select class="form-control" id="priority-{{ $ticket->id }}" name="priority">@foreach(['low','normal','high','urgent'] as $priority)<option value="{{ $priority }}" @selected($ticket->priority === $priority)>{{ \Illuminate\Support\Str::headline($priority) }}</option>@endforeach</select></div>
                        <div><label class="mb-1 block text-xs font-bold" for="assignee-{{ $ticket->id }}">Assign to admin</label><select class="form-control" id="assignee-{{ $ticket->id }}" name="assigned_to"><option value="">Unassigned</option>@foreach($administrators as $administrator)<option value="{{ $administrator->id }}" @selected((int) $ticket->assigned_to === (int) $administrator->id)>{{ $administrator->name }}</option>@endforeach</select></div>
                        <div class="sm:col-span-2 xl:col-span-4"><label class="mb-1 block text-xs font-bold" for="reason-{{ $ticket->id }}">Required status/assignment reason</label><textarea class="form-control" id="reason-{{ $ticket->id }}" name="reason" minlength="10" maxlength="2000" required></textarea></div>
                        <div class="sm:col-span-2 xl:col-span-4"><label class="mb-1 block text-xs font-bold" for="message-{{ $ticket->id }}">Reply to shareholder or add internal note</label><textarea class="form-control" id="message-{{ $ticket->id }}" name="message" minlength="3" maxlength="10000"></textarea><label class="mt-2 inline-flex items-center gap-2 text-xs"><input type="checkbox" name="is_internal" value="1"> Internal note (not visible to shareholder)</label></div>
                        <div class="sm:col-span-2 xl:col-span-4"><label class="mb-1 block text-xs font-bold" for="attachments-{{ $ticket->id }}">Reply attachments (optional)</label><input class="form-control" id="attachments-{{ $ticket->id }}" name="attachments[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png"></div>
                        <div class="sm:col-span-2 xl:col-span-4"><button class="button button-primary" type="submit">Save ticket update</button></div>
                    </form>
                </details>
            </x-card>
        @empty
            <x-empty-state title="No support tickets found" text="New complaints and support cases will appear here." />
        @endforelse
    </div>
    <div class="mt-5">{{ $tickets->links() }}</div>
</section>
@endsection
