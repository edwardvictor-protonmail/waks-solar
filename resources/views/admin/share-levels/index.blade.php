@extends('layouts.admin')
@section('title', 'Share levels | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Central configuration</p>
    <h1 class="mt-2 font-display text-5xl">Shareholder levels</h1>
    <p class="mt-3 max-w-3xl text-sm leading-6 text-stone">Amounts are stored centrally as integer kobo. Changes never rewrite application price snapshots or ownership allocation rules.</p>
    <div class="mt-7 grid gap-5 xl:grid-cols-3">
        @foreach($levels as $level)
            @php($amountInput = intdiv($level->amount_kobo, 100).'.'.str_pad((string) ($level->amount_kobo % 100), 2, '0', STR_PAD_LEFT))
            <x-card>
                <div class="flex items-start justify-between gap-3"><div><h2 class="font-display text-2xl">{{ $level->name }}</h2><p class="mt-1 text-xs text-stone">Code: {{ $level->code }} · {{ $level->offering_count }} department offering(s)</p></div><x-status-badge variant="{{ $level->is_enabled ? 'gold' : 'neutral' }}">{{ $level->is_enabled ? 'Enabled' : 'Disabled' }}</x-status-badge></div>
                <form method="POST" action="{{ route('admin.share-levels.update', $level) }}" class="mt-5 space-y-4">
                    @csrf @method('PUT')
                    <div><label class="mb-2 block text-sm font-bold" for="amount-{{ $level->id }}">Contribution amount (NGN)</label><input class="form-control" id="amount-{{ $level->id }}" name="amount" inputmode="decimal" value="{{ $amountInput }}" required></div>
                    <label class="flex items-center gap-3 text-sm font-semibold"><input type="hidden" name="is_enabled" value="0"><input type="checkbox" name="is_enabled" value="1" @checked($level->is_enabled)> Available globally for approved offerings</label>
                    <div><label class="mb-2 block text-sm font-bold" for="reason-{{ $level->id }}">Reason for change</label><textarea class="form-control" id="reason-{{ $level->id }}" name="reason" minlength="10" maxlength="2000" required></textarea></div>
                    <button class="button button-primary" type="submit">Save level</button>
                </form>
                @if($level->changeHistory->isNotEmpty())
                    <details class="mt-5 border-t border-warm-border pt-4"><summary class="cursor-pointer text-sm font-bold">Change history ({{ $level->changeHistory->count() }})</summary><ul class="mt-3 space-y-3 text-xs text-stone">@foreach($level->changeHistory->take(5) as $change)<li>{{ $change->changed_at->format('j M Y') }} · <x-money :amount-kobo="$change->from_amount_kobo" /> → <x-money :amount-kobo="$change->to_amount_kobo" /> · {{ $change->reason }}</li>@endforeach</ul></details>
                @endif
            </x-card>
        @endforeach
    </div>
</section>
@endsection
