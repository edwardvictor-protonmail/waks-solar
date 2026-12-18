@extends('layouts.shareholder')
@section('title', 'Support requests | WAKS SOLAR')
@section('content')
<section>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Private support</p>
            <h1 class="mt-2 font-display text-5xl">Complaints & support</h1>
            <p class="mt-3 text-stone">Submit a private request and follow its status and replies.</p>
        </div>
        <a class="button button-primary" href="{{ route('support.tickets.create') }}">Create support request</a>
    </div>
    <div class="mt-6 space-y-3">
        @forelse($tickets as $ticket)
            <a class="card block p-5 transition hover:border-[#B9975B]" href="{{ route('support.tickets.show', $ticket->reference) }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $ticket->reference }} · {{ $ticket->department?->name ?? 'Company support' }}</p>
                        <h2 class="mt-1 font-display text-2xl">{{ $ticket->subject }}</h2>
                        <p class="mt-2 text-sm text-stone">{{ $ticket->messages_count }} {{ \Illuminate\Support\Str::plural('message', $ticket->messages_count) }} · Updated {{ $ticket->updated_at->format('j M Y, g:i a') }}</p>
                    </div>
                    <x-status-badge>{{ \Illuminate\Support\Str::headline($ticket->status) }}</x-status-badge>
                </div>
            </a>
        @empty
            <x-card><x-empty-state title="No support requests" text="Create a request if you need help with your account or application." /></x-card>
        @endforelse
    </div>
    @if($tickets->hasPages())
        <div class="mt-6">{{ $tickets->links() }}</div>
    @endif
</section>
@endsection
