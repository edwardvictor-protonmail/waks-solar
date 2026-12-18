@extends('layouts.admin')
@section('title', 'Shareholders | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account administration</p>
    <h1 class="mt-2 font-display text-5xl">Shareholders</h1>
    <form method="GET" class="mt-6 grid gap-3 lg:grid-cols-[minmax(0,1fr)_220px_auto_auto_auto]">
        <label class="sr-only" for="shareholder-search">Search shareholder name, number, phone or email</label>
        <input id="shareholder-search" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, shareholder ID, phone or email">
        <label class="sr-only" for="shareholder-status">Filter by account status</label>
        <select id="shareholder-status" class="form-control" name="status">
            <option value="">All account statuses</option>
            @foreach(['pending', 'verified', 'rejected', 'suspended'] as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
            @endforeach
        </select>
        <button class="button button-primary" type="submit">Search</button>
        <a class="button button-secondary" href="{{ route('admin.shareholders.export', request()->only(['q', 'status'])) }}">Export CSV</a>
        <a class="button button-secondary" href="{{ route('admin.shareholders.export.pdf', request()->only(['q', 'status'])) }}">Export PDF</a>
    </form>
    <div class="table-shell mt-6 border border-warm-border bg-white">
        <table class="w-full min-w-[780px] text-left text-sm">
            <thead class="bg-ivory text-xs uppercase tracking-wide text-stone"><tr><th class="px-4 py-3">Shareholder</th><th class="px-4 py-3">Shareholder ID</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Account status</th><th class="px-4 py-3">Identity cases</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-warm-border">
                @forelse($shareholders as $profile)
                    <tr>
                        <td class="px-4 py-3"><strong>{{ $profile->user->name }}</strong><span class="mt-1 block text-xs text-stone">{{ $profile->user->email }}</span></td>
                        <td class="px-4 py-3">{{ $profile->shareholder_number }}</td>
                        <td class="px-4 py-3">{{ $profile->phone_number ?? 'Not supplied' }}</td>
                        <td class="px-4 py-3"><x-status-badge variant="{{ $profile->status === 'verified' ? 'gold' : 'neutral' }}">{{ \Illuminate\Support\Str::headline($profile->status) }}</x-status-badge></td>
                        <td class="px-4 py-3">{{ $profile->pending_identity_cases }} pending</td>
                        <td class="px-4 py-3 text-right"><a class="font-semibold text-[#806840] underline underline-offset-4" href="{{ route('admin.shareholders.show', $profile) }}">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-stone">No shareholder records match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $shareholders->links() }}</div>
</section>
@endsection
