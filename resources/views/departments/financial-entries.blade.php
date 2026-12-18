@extends('layouts.department-dashboard')

@section('title', 'Financial records | '.$department->name.' | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Department finance</p>
    <h1 class="mt-3 font-display text-5xl">Financial records</h1>
    <p class="mt-3 max-w-3xl leading-7 text-stone">New entries are pending until an authorized reviewer approves them. Recordings cannot be edited or deleted; correct an approved record with a reviewed reversal.</p>

    @if(in_array(session('status'), ['financial-entry-recorded', 'financial-entry-reviewed', 'financial-entry-reversal-recorded', 'distribution-recorded', 'distribution-reviewed'], true))
        <x-alert class="mt-5">The financial record update was saved with its audit history.</x-alert>
    @endif

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <x-card>
            <h2 class="font-display text-2xl">Record income, expense or operating cost</h2>
            <form method="POST" action="{{ route('departments.dashboard.financial-entries.store', $department->slug) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label class="mb-2 block text-sm font-bold" for="entry_type">Record type</label>
                    <select class="form-control" id="entry_type" name="entry_type" required>
                        <option value="income" @selected(old('entry_type') === 'income')>Department income</option>
                        <option value="expense" @selected(old('entry_type') === 'expense')>Department expense</option>
                        <option value="operating_cost" @selected(old('entry_type') === 'operating_cost')>Operating cost</option>
                    </select>
                    @error('entry_type')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="category">Category</label>
                    <input class="form-control" id="category" name="category" value="{{ old('category') }}" maxlength="80" required>
                    @error('category')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="amount">Amount (NGN)</label>
                    <input class="form-control" id="amount" name="amount" type="number" min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount') }}" required>
                    @error('amount')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="effective_at">Record date</label>
                    <input class="form-control" id="effective_at" name="effective_at" type="date" max="{{ now()->toDateString() }}" value="{{ old('effective_at', now()->toDateString()) }}" required>
                    @error('effective_at')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-bold" for="description">Description</label>
                    <textarea class="form-control min-h-24" id="description" name="description" maxlength="5000" required>{{ old('description') }}</textarea>
                    @error('description')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="source_reference">Source / supporting reference</label>
                    <input class="form-control" id="source_reference" name="source_reference" value="{{ old('source_reference') }}" maxlength="255">
                    @error('source_reference')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="period">Operating period (optional)</label>
                    <input class="form-control" id="period" name="period" value="{{ old('period') }}" placeholder="e.g. 2026-12" maxlength="20">
                    @error('period')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                @error('entry')<p role="alert" class="sm:col-span-2 text-sm text-red-800">{{ $message }}</p>@enderror
                <button class="button button-primary sm:col-span-2 sm:justify-self-start" type="submit">Submit for review</button>
            </form>
        </x-card>

        <x-card>
            <h2 class="font-display text-2xl">Distribution record</h2>
            @if($currentPolicy)
                <p class="mt-3 text-sm leading-6 text-stone">Current approved policy v{{ $currentPolicy->version }}: <span class="font-semibold text-ink">{{ $currentPolicy->title }}</span>. A second reviewer must approve the record before it affects the reconciled balance.</p>
                <form method="POST" action="{{ route('departments.dashboard.distributions.store', $department->slug) }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-2 block text-sm font-bold" for="distribution_amount">Department distribution amount (NGN)</label>
                        <input class="form-control" id="distribution_amount" name="amount" type="number" min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount') }}" required>
                        @error('amount')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold" for="distribution_description">Description</label>
                        <textarea class="form-control min-h-24" id="distribution_description" name="description" maxlength="5000" required>{{ old('description') }}</textarea>
                        @error('description')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                    </div>
                    @error('distribution_policy')<p role="alert" class="text-sm text-red-800">{{ $message }}</p>@enderror
                    <button class="button button-secondary" type="submit">Submit distribution for review</button>
                </form>
            @else
                <p class="mt-3 leading-7 text-stone">No currently effective company-approved distribution policy exists. Distribution records cannot be created until one is formally approved.</p>
            @endif
            <a class="mt-5 inline-flex text-sm font-semibold text-[#806840] underline underline-offset-4" href="{{ route('departments.dashboard.distribution-policies', $department->slug) }}">View or propose a policy</a>
        </x-card>
    </div>

    <section class="mt-10">
        <h2 class="font-display text-3xl">Financial ledger</h2>
        <div class="mt-4 card p-0">
            @if($entries->isEmpty())
                <x-empty-state title="No financial entries" text="New income and cost records will appear here as pending until reviewed." />
            @else
                <div class="divide-y divide-warm-border">
                    @foreach($entries as $entry)
                        <article class="p-5 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ str_replace('_', ' ', $entry->entry_type) }} · {{ $entry->reference }}</p>
                                    <h3 class="mt-2 font-semibold">{{ $entry->description }}</h3>
                                    <p class="mt-1 text-sm text-stone">Recorded {{ $entry->created_at->format('j M Y') }} by {{ $entry->recorder?->name ?? 'Former account' }} · effective {{ $entry->effective_at?->format('j M Y') ?? '—' }}</p>
                                    @if($entry->reversalOf)
                                        <p class="mt-1 text-xs text-stone">Reversal of {{ $entry->reversalOf->reference }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-stone">
                                        {{ $entry->income?->income_category ?? $entry->expense?->expense_category ?? $entry->operatingCost?->cost_category ?? '' }}
                                        @if($entry->income?->source_reference || $entry->expense?->payee_reference)
                                            · Reference {{ $entry->income?->source_reference ?? $entry->expense?->payee_reference }}
                                        @endif
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="font-display text-2xl"><x-money :amount-kobo="$entry->amount_kobo" /></p>
                                    <x-status-badge variant="{{ $entry->status === 'approved' ? 'gold' : 'neutral' }}">{{ $entry->status }}</x-status-badge>
                                </div>
                            </div>

                            @if($entry->status === 'pending' && $entry->entry_type !== 'distribution' && $entry->recorded_by !== auth()->id())
                                <form method="POST" action="{{ route('departments.dashboard.financial-entries.review', ['department' => $department->slug, 'entry' => $entry->id]) }}" class="mt-5 grid gap-3 border-t border-warm-border pt-4 md:grid-cols-[160px_1fr_auto] md:items-end">
                                    @csrf
                                    <div>
                                        <label class="mb-2 block text-sm font-bold" for="entry-decision-{{ $entry->id }}">Decision</label>
                                        <select class="form-control" id="entry-decision-{{ $entry->id }}" name="decision" required><option value="approved">Approve</option><option value="rejected">Reject</option></select>
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-sm font-bold" for="entry-reason-{{ $entry->id }}">Review reason</label>
                                        <input class="form-control" id="entry-reason-{{ $entry->id }}" name="reason" minlength="10" maxlength="2000" required>
                                    </div>
                                    <button class="button button-secondary" type="submit">Review entry</button>
                                </form>
                            @elseif($entry->status === 'pending' && $entry->recorded_by === auth()->id())
                                <p class="mt-4 text-xs text-stone">Independent review is required; you cannot approve your own entry.</p>
                            @endif

                            @if($entry->status === 'approved' && $entry->entry_type !== 'reversal' && $entry->reversals->whereIn('status', ['pending', 'approved'])->isEmpty())
                                <details class="mt-4 border-t border-warm-border pt-4">
                                    <summary class="cursor-pointer text-sm font-semibold text-[#806840]">Record a correction / reversal</summary>
                                    <form method="POST" action="{{ route('departments.dashboard.financial-entries.reverse', ['department' => $department->slug, 'entry' => $entry->id]) }}" class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                                        @csrf
                                        <div><label class="mb-2 block text-sm font-bold" for="reversal-reason-{{ $entry->id }}">Reason</label><input class="form-control" id="reversal-reason-{{ $entry->id }}" name="reason" minlength="10" maxlength="2000" required></div>
                                        <button class="button button-secondary" type="submit">Submit reversal</button>
                                    </form>
                                </details>
                            @endif

                            @if($entry->statusHistory->isNotEmpty())
                                <details class="mt-4 text-sm">
                                    <summary class="cursor-pointer font-semibold text-stone">Status history ({{ $entry->statusHistory->count() }})</summary>
                                    <ol class="mt-3 space-y-2 border-l border-warm-border pl-4">
                                        @foreach($entry->statusHistory as $history)
                                            <li><span class="font-semibold">{{ $history->to_status }}</span> · {{ $history->changed_at?->format('j M Y, g:i a') }}{{ $history->reason ? ' · '.$history->reason : '' }}</li>
                                        @endforeach
                                    </ol>
                                </details>
                            @endif
                        </article>
                    @endforeach
                </div>
                @if($entries->hasPages())<div class="border-t border-warm-border px-5 py-4">{{ $entries->links() }}</div>@endif
            @endif
        </div>
    </section>

    <section class="mt-10">
        <h2 class="font-display text-3xl">Distribution review</h2>
        <div class="mt-4 space-y-3">
            @forelse($distributionRecords as $distribution)
                <article class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">Policy v{{ $distribution->policy?->version ?? '—' }} · {{ $distribution->reference }}</p>
                            <h3 class="mt-2 font-semibold">{{ $distribution->financialEntry->description }}</h3>
                            <p class="mt-1 text-sm text-stone"><x-money :amount-kobo="$distribution->financialEntry->amount_kobo" /> · recorded by {{ $distribution->financialEntry->recorder?->name ?? 'Former account' }}</p>
                        </div>
                        <x-status-badge variant="{{ $distribution->status === 'approved' ? 'gold' : 'neutral' }}">{{ $distribution->status }}</x-status-badge>
                    </div>
                    @if($distribution->status === 'pending' && $distribution->financialEntry->recorded_by !== auth()->id())
                        <form method="POST" action="{{ route('departments.dashboard.distributions.review', ['department' => $department->slug, 'distribution' => $distribution->id]) }}" class="mt-5 grid gap-3 border-t border-warm-border pt-4 md:grid-cols-[160px_1fr_auto] md:items-end">
                            @csrf
                            <div><label class="mb-2 block text-sm font-bold" for="distribution-decision-{{ $distribution->id }}">Decision</label><select class="form-control" id="distribution-decision-{{ $distribution->id }}" name="decision" required><option value="approved">Approve</option><option value="rejected">Reject</option></select></div>
                            <div><label class="mb-2 block text-sm font-bold" for="distribution-reason-{{ $distribution->id }}">Reason</label><input class="form-control" id="distribution-reason-{{ $distribution->id }}" name="reason" minlength="10" maxlength="2000" required></div>
                            <button class="button button-secondary" type="submit">Review distribution</button>
                        </form>
                    @elseif($distribution->status === 'pending')
                        <p class="mt-4 text-xs text-stone">Independent review is required; you cannot approve your own distribution.</p>
                    @endif
                </article>
            @empty
                <x-card><x-empty-state title="No distribution records" text="Distribution submissions and decisions will appear here." /></x-card>
            @endforelse
        </div>
        @if($distributionRecords->hasPages())<div class="mt-5">{{ $distributionRecords->links() }}</div>@endif
    </section>
</section>
@endsection
