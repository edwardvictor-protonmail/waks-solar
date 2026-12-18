@extends('layouts.admin')

@section('title', 'Certificates | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Company administration</p>
        <h1 class="mt-4 font-display text-5xl">Digital certificates</h1>
        <p class="mt-4 max-w-3xl leading-7 text-stone">Certificates are retained with their complete status history. Pending records cannot be downloaded or publicly verified as issued.</p>
        @if(str_starts_with((string) session('status'), 'certificate-'))
            <x-alert class="mt-6">The certificate action was recorded.</x-alert>
        @endif
        @if($errors->any())
            <x-alert class="mt-6" title="Certificate action could not be saved">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </x-alert>
        @endif
        <div class="mt-8 space-y-6">
            @forelse($certificates as $certificate)
                @php($record = $certificate->ownershipRecord)
                <x-card>
                    <div class="flex flex-col justify-between gap-4 border-b border-warm-border pb-5 sm:flex-row">
                        <div>
                            <h2 class="font-display text-3xl">{{ $certificate->certificate_number }}</h2>
                            <p class="mt-1 text-sm text-stone">{{ $record->application->applicant_name_snapshot }} · {{ $record->application->shareholder_number_snapshot }}</p>
                            <p class="mt-1 text-sm text-stone">{{ $record->department->name }} · {{ $record->shareholderLevel->name }}</p>
                            <p class="mt-1 text-xs text-stone">Ownership approved {{ $record->approved_at->toDayDateTimeString() }}</p>
                        </div>
                        <x-status-badge>{{ \Illuminate\Support\Str::headline($certificate->status) }}</x-status-badge>
                    </div>
                    @if($certificate->status === 'issued')
                        <div class="mt-5 flex flex-wrap items-center gap-5">
                            <a class="font-bold text-[#806840] underline underline-offset-4" href="{{ route('admin.certificates.download', $certificate) }}">Download PDF</a>
                            <form method="POST" action="{{ route('admin.certificates.replace', $certificate) }}" class="flex flex-wrap gap-3">
                                @csrf
                                <input class="form-control min-w-56" name="reason" minlength="5" maxlength="2000" placeholder="Replacement reason" required>
                                <button class="button button-secondary" type="submit">Replace</button>
                            </form>
                            <form method="POST" action="{{ route('admin.certificates.revoke', $certificate) }}" class="flex flex-wrap gap-3">
                                @csrf
                                <input class="form-control min-w-56" name="reason" minlength="5" maxlength="2000" placeholder="Revocation reason" required>
                                <button class="button button-secondary" type="submit">Revoke</button>
                            </form>
                            <form method="POST" action="{{ route('admin.certificates.expire', $certificate) }}" class="flex flex-wrap gap-3">
                                @csrf
                                <input class="form-control min-w-56" name="reason" minlength="5" maxlength="2000" placeholder="Expiry reason" required>
                                <button class="button button-secondary" type="submit">Mark expired</button>
                            </form>
                        </div>
                    @elseif($certificate->status === 'pending')
                        <form method="POST" action="{{ route('admin.certificates.issue', $certificate) }}" class="mt-5">
                            @csrf
                            <button class="button button-primary" type="submit">Issue certificate</button>
                        </form>
                    @endif
                    <ol class="mt-5 space-y-2 border-t border-warm-border pt-4 text-sm">
                        @foreach($certificate->statusHistory as $history)
                            <li>
                                <span class="font-semibold">{{ \Illuminate\Support\Str::headline($history->to_status) }}</span>
                                <span class="ml-2 text-stone">{{ $history->changed_at->toDayDateTimeString() }}</span>
                                @if($history->reason)<p class="mt-1 text-stone">{{ $history->reason }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                </x-card>
            @empty
                <x-empty-state title="No certificates" text="A pending certificate record is created only after final ownership approval." />
            @endforelse
        </div>
        <div class="mt-8">{{ $certificates->links() }}</div>
    </div>
</section>
@endsection
