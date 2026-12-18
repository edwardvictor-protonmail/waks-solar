@extends('layouts.shareholder')
@section('title', 'Notifications | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account updates</p>
    <h1 class="mt-3 font-display text-5xl">Notifications</h1>
    <p class="mt-3 text-stone">{{ number_format($unreadCount) }} unread {{ \Illuminate\Support\Str::plural('notification', $unreadCount) }}</p>

    @if(session('status') === 'notification-read')
        <x-alert class="mt-5">Notification marked as read.</x-alert>
    @endif

    <div class="mt-6 space-y-3">
        @forelse($notifications as $notification)
            <article class="card flex items-start gap-4 p-5">
                <span class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full {{ $notification->read_at ? 'bg-warm-border' : 'bg-gold' }}" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="font-semibold">{{ data_get($notification->data, 'title', 'Account update') }}</h2>
                        @unless($notification->read_at)
                            <x-status-badge variant="gold">Unread</x-status-badge>
                        @endunless
                    </div>
                    <p class="mt-2 leading-6 text-stone">{{ data_get($notification->data, 'message', data_get($notification->data, 'body', 'There is an update for your shareholder account.')) }}</p>
                    <p class="mt-2 text-xs text-stone">{{ $notification->created_at?->format('j M Y, g:i a') }}</p>
                </div>
                @if($notification->action_url)
                    @if($notification->read_at)
                        <a class="shrink-0 text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ $notification->action_url }}">Open</a>
                    @else
                        <form method="POST" action="{{ route('shareholder.dashboard.notifications.read', $notification->id) }}">
                            @csrf
                            <button class="shrink-0 text-sm font-semibold text-[#806840] underline underline-offset-4" type="submit">Open</button>
                        </form>
                    @endif
                @elseif(!$notification->read_at)
                    <form method="POST" action="{{ route('shareholder.dashboard.notifications.read', $notification->id) }}">
                        @csrf
                        <button class="shrink-0 text-sm font-semibold text-[#806840] underline underline-offset-4" type="submit">Mark read</button>
                    </form>
                @endif
            </article>
        @empty
            <x-card><x-empty-state title="You’re all caught up" text="Relevant notifications for your account will be shown here." /></x-card>
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</section>
@endsection
