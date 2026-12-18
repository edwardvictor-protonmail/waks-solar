@extends('layouts.shareholder')
@section('title', $ticket->subject.' | WAKS SOLAR Support')
@section('content')
<section class="mx-auto max-w-4xl">
    <a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('support.tickets.index') }}">← Support requests</a>
    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">{{ $ticket->reference }} · {{ $ticket->department?->name ?? 'Company support' }}</p>
            <h1 class="mt-2 font-display text-4xl">{{ $ticket->subject }}</h1>
            <p class="mt-2 text-sm text-stone">Submitted {{ $ticket->created_at->format('j M Y, g:i a') }}</p>
        </div>
        <x-status-badge>{{ \Illuminate\Support\Str::headline($ticket->status) }}</x-status-badge>
    </div>
    @if(session('status') === 'support-reply-sent')
        <x-alert class="mt-5">Your reply has been added.</x-alert>
    @endif
    <div class="mt-6 space-y-4">
        @foreach($ticket->messages as $message)
            <article class="card p-5">
                <div class="flex flex-wrap justify-between gap-2">
                    <p class="font-semibold">{{ $message->user?->id === auth()->id() ? 'You' : ($message->user?->name ?? 'WAKS SOLAR Support') }}</p>
                    <time class="text-xs text-stone" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('j M Y, g:i a') }}</time>
                </div>
                <p class="mt-3 whitespace-pre-wrap text-sm leading-7 text-stone">{{ $message->body }}</p>
                @if($message->attachments->isNotEmpty())
                    <ul class="mt-4 space-y-2 border-t border-warm-border pt-3">
                        @foreach($message->attachments as $attachment)
                            <li><a class="text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('support.attachments.download', $attachment) }}">{{ $attachment->original_name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </article>
        @endforeach
    </div>
    @if($ticket->status !== 'closed')
        <x-card class="mt-6">
            <h2 class="font-display text-2xl">Reply to support</h2>
            <form method="POST" action="{{ route('support.tickets.reply', $ticket->reference) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-bold" for="message">Your message</label>
                    <textarea class="form-control min-h-32" id="message" name="message" required minlength="3" maxlength="10000">{{ old('message') }}</textarea>
                    @error('message')<p class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-bold" for="attachments">Attachments (optional)</label>
                    <input class="form-control" id="attachments" name="attachments[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png">
                    @error('attachments.*')<p class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <button class="button button-primary" type="submit">Send reply</button>
            </form>
        </x-card>
    @else
        <x-alert class="mt-6">This request is closed. Create a new request if you need more help.</x-alert>
    @endif
    <x-card class="mt-6">
        <h2 class="font-display text-xl">Status history</h2>
        <ol class="mt-3 space-y-2">
            @foreach($ticket->statusHistory as $history)
                <li class="flex justify-between gap-4 text-sm">
                    <span>{{ \Illuminate\Support\Str::headline($history->to_status) }}</span>
                    <time class="text-stone" datetime="{{ $history->changed_at->toIso8601String() }}">{{ $history->changed_at->format('j M Y, g:i a') }}</time>
                </li>
            @endforeach
        </ol>
    </x-card>
</section>
@endsection
