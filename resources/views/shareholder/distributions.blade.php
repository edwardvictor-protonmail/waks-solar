@extends('layouts.shareholder')
@section('title', 'Approved distributions | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Department records</p>
    <h1 class="mt-3 font-display text-5xl">Distributions</h1>
    <x-alert class="mt-5">
        These are recorded department-level distribution decisions for departments where you have approved ownership. They are not a calculation or confirmation of your individual entitlement.
    </x-alert>

    <div class="mt-6 space-y-4">
        @forelse($distributions as $distribution)
            <article class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $distribution->department->name }}</p>
                        <h2 class="mt-2 font-display text-2xl">Distribution {{ $distribution->reference }}</h2>
                    </div>
                    <x-status-badge variant="gold">Approved</x-status-badge>
                </div>
                <dl class="mt-5 grid gap-4 border-t border-warm-border pt-4 sm:grid-cols-3">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone">Department record amount</dt><dd class="mt-2 font-semibold"><x-money :amount-kobo="$distribution->financialEntry->amount_kobo" /></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone">Approved</dt><dd class="mt-2 text-sm">{{ $distribution->approved_at?->format('j M Y') ?? '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone">Distribution date</dt><dd class="mt-2 text-sm">{{ $distribution->distributed_at?->format('j M Y') ?? 'Not recorded' }}</dd></div>
                </dl>
            </article>
        @empty
            <x-card><x-empty-state title="No approved distributions recorded" text="Only approved distribution records for your departments will appear here. No future or estimated returns are calculated." /></x-card>
        @endforelse
    </div>
    @if($distributions->hasPages())
        <div class="mt-6">{{ $distributions->links() }}</div>
    @endif
</section>
@endsection
