@extends('layouts.admin')
@section('title', 'Department offerings | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Offering controls</p>
    <h1 class="mt-2 font-display text-5xl">Department availability</h1>
    <p class="mt-3 max-w-3xl text-sm leading-6 text-stone">Published offers can be withdrawn with a recorded reason. Re-enabling requires a new offering review and approved terms/allocation rules; this panel does not invent or approve allocations.</p>
    <div class="table-shell mt-7 border border-warm-border bg-white">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-ivory text-xs uppercase tracking-wide text-stone"><tr><th class="px-4 py-3">Department</th><th class="px-4 py-3">Level</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Terms / rule</th><th class="px-4 py-3">Applications</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-warm-border">
                @forelse($offerings as $offering)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $offering->department->name }}<span class="block text-xs font-normal text-stone">v{{ $offering->version }}</span></td>
                        <td class="px-4 py-3">{{ $offering->shareholderLevel->name }}</td>
                        <td class="px-4 py-3"><x-money :amount-kobo="$offering->amount_kobo" /></td>
                        <td class="px-4 py-3 text-xs text-stone">Terms {{ $offering->termsVersion?->version ?? '—' }} · rule {{ $offering->allocationRule?->version ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $offering->applications_count }}</td>
                        <td class="px-4 py-3"><x-status-badge>{{ \Illuminate\Support\Str::headline($offering->status) }}</x-status-badge></td>
                        <td class="px-4 py-3">
                            @if($offering->status === 'approved' && $offering->is_public)
                                <form method="POST" action="{{ route('admin.department-offerings.suspend', $offering) }}" onsubmit="return confirm('Withdraw this public offer without deleting its records?')">@csrf<textarea class="form-control mb-2" name="reason" minlength="10" maxlength="2000" placeholder="Reason for withdrawal" required></textarea><button class="text-sm font-bold text-red-800 underline" type="submit">Suspend offer</button></form>
                            @else
                                <span class="text-xs text-stone">Not publicly accepting applications</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-stone">No approved offerings have been created.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $offerings->links() }}</div>
</section>
@endsection
