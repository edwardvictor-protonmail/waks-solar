@extends('layouts.admin')
@section('title', 'Identity reviews | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Company administration</p>
        <h1 class="mt-4 font-display text-5xl">Identity review queue</h1>
        <p class="mt-4 max-w-3xl leading-7 text-stone">Review documents privately. Approval stores only a keyed identity fingerprint, not the identity number entered for matching.</p>
        @if(session('status') === 'identity-review-saved')
            <x-alert class="mt-6">The review decision and its history were saved.</x-alert>
        @endif
        <div class="mt-8 space-y-6">
            @forelse($verifications as $verification)
                <x-card>
                    <div class="flex flex-col justify-between gap-4 border-b border-warm-border pb-5 sm:flex-row sm:items-start">
                        <div>
                            <h2 class="font-display text-3xl">{{ $verification->shareholderProfile->user->name }}</h2>
                            <p class="mt-1 text-sm text-stone">{{ $verification->shareholderProfile->shareholder_number }}</p>
                            <p class="mt-1 text-sm text-stone">{{ $verification->shareholderProfile->user->email }}</p>
                        </div>
                        <x-status-badge>{{ str_replace('_', ' ', $verification->status) }}</x-status-badge>
                    </div>
                    <div class="mt-5">
                        <p class="text-sm font-bold">Private identity documents</p>
                        <ul class="mt-2 space-y-2 text-sm">
                            @foreach($verification->documents as $document)
                                <li>
                                    <a class="font-semibold underline" href="{{ route('admin.identity-documents.download', $document) }}">
                                        {{ $document->original_name ?? 'Identity document' }}
                                    </a>
                                    <span class="ml-2 text-stone">{{ strtoupper($document->mime_type ?? 'file') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <form method="POST" action="{{ route('admin.identity-reviews.review', $verification) }}" class="mt-6 grid gap-5 border-t border-warm-border pt-6 md:grid-cols-2">
                        @csrf
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="status-{{ $verification->id }}">Decision</label>
                            <select class="form-control" id="status-{{ $verification->id }}" name="status" required>
                                <option value="approved">Approve</option>
                                <option value="rejected">Reject</option>
                                <option value="more_information_required">Request more information</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="identity-reference-{{ $verification->id }}">Identity reference (approval only)</label>
                            <input class="form-control" id="identity-reference-{{ $verification->id }}" name="identity_reference" autocomplete="off">
                            <p class="mt-2 text-xs text-stone">Used only to prevent duplicate verified accounts; never stored as plain text.</p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-bold" for="review-notes-{{ $verification->id }}">Internal review notes</label>
                            <textarea class="form-control min-h-24" id="review-notes-{{ $verification->id }}" name="review_notes"></textarea>
                            @error('review_notes')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                        </div>
                        @error('identity_reference')<p class="text-sm text-red-800 md:col-span-2" role="alert">{{ $message }}</p>@enderror
                        <button class="button button-primary md:col-span-2 md:justify-self-start" type="submit">Save review decision</button>
                    </form>
                </x-card>
            @empty
                <x-empty-state title="No identity reviews" text="No identity verification cases have been submitted." />
            @endforelse
        </div>
        <div class="mt-8">{{ $verifications->links() }}</div>
    </div>
</section>
@endsection
