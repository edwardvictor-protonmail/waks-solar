@extends('layouts.shareholder')
@section('title', 'My certificates | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Ownership documents</p>
    <h1 class="mt-3 font-display text-5xl">My certificates</h1>
    <p class="mt-3 max-w-2xl leading-7 text-stone">A certificate is available only for approved ownership. Its public verification page does not reveal private shareholder information.</p>

    <div class="mt-8 grid gap-4 md:grid-cols-2">
        @forelse($certificates as $certificate)
            <article id="certificate-{{ $certificate->id }}" class="card p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $certificate->ownershipRecord->department->name }}</p>
                        <h2 class="mt-2 font-display text-2xl">{{ $certificate->certificate_number }}</h2>
                        <p class="mt-1 text-sm text-stone">{{ $certificate->ownershipRecord->shareholderLevel->name }}</p>
                    </div>
                    <x-status-badge variant="{{ $certificate->status === 'issued' ? 'gold' : 'neutral' }}">{{ $certificate->status }}</x-status-badge>
                </div>
                <dl class="mt-5 divide-y divide-warm-border border-t border-warm-border text-sm">
                    <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Verified contribution</dt><dd class="font-semibold"><x-money :amount-kobo="$certificate->ownershipRecord->contribution_amount_kobo" /></dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Issued</dt><dd class="font-semibold">{{ $certificate->issued_at?->format('j M Y') ?? 'Not issued' }}</dd></div>
                </dl>
                @if($certificate->status === 'issued' && $certificate->document_path)
                    <a class="button button-primary mt-4" href="{{ route('certificates.download', $certificate) }}">Download PDF</a>
                    <p class="mt-3 text-xs leading-5 text-stone">Use the QR code in the PDF to verify certificate status.</p>
                @else
                    <p class="mt-4 text-sm text-stone">This certificate is not currently available for download.</p>
                @endif
            </article>
        @empty
            <div class="md:col-span-2"><x-card><x-empty-state title="No certificates available" text="Certificates appear after ownership has been approved and a certificate has been issued." /></x-card></div>
        @endforelse
    </div>
    @if($certificates->hasPages())
        <div class="mt-6">{{ $certificates->links() }}</div>
    @endif
</section>
@endsection
