@extends('layouts.shareholder')
@section('title', 'Identity verification | WAKS SOLAR')
@section('content')
<section class="py-16">
    <div class="container-wide max-w-3xl">
        <x-breadcrumb :items="[['label' => 'My profile', 'url' => route('profile.show')], ['label' => 'Identity verification']]" />
        <x-card class="mt-8">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Manual review</p>
            <h1 class="mt-4 font-display text-4xl">Identity verification</h1>
            <p class="mt-4 leading-7 text-stone">Status: <strong>{{ str_replace('_', ' ', $verification?->status ?? 'not_started') }}</strong></p>
            <p class="mt-3 leading-7 text-stone">Identity documents are kept in private storage and reviewed by an authorized company administrator.</p>
            <x-alert title="Face verification unavailable" class="mt-5">
                No approved face-verification provider is configured. A profile photograph is not face verification. Face verification is currently pending or unavailable and must not be represented as completed.
            </x-alert>
            @if(session('status') === 'identity-submitted')
                <x-alert class="mt-6">Your documents were submitted for review.</x-alert>
            @endif
            @if($verification?->status === 'more_information_required')
                <x-alert title="More information required" class="mt-6">An administrator has requested additional information. Please upload the requested document(s).</x-alert>
            @endif
            @error('documents')<p class="mt-4 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            @error('consent')<p class="mt-4 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            @if(!in_array($verification?->status, ['approved', 'pending'], true))
                <form method="POST" action="{{ route('profile.identity.store') }}" enctype="multipart/form-data" class="mt-7 border-t border-warm-border pt-6">
                    @csrf
                    <label class="mb-2 block text-sm font-bold" for="documents">Identity document(s)</label>
                    <input class="form-control" id="documents" name="documents[]" type="file" accept="image/jpeg,image/png,application/pdf" multiple required>
                    <p class="mt-2 text-xs leading-5 text-stone">Up to five JPG, PNG or PDF files, 5 MB each.</p>
                    <label class="mt-5 flex items-start gap-3 text-sm leading-6">
                        <input class="mt-1 h-4 w-4 accent-[#B9975B]" type="checkbox" name="consent" value="1" required>
                        <span>I consent to secure storage and manual review of these identity documents for account verification.</span>
                    </label>
                    <button class="button button-primary mt-6" type="submit">Submit for review</button>
                </form>
            @endif
        </x-card>
    </div>
</section>
@endsection
