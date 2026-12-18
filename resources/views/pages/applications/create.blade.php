@extends('layouts.shareholder')

@section('title', 'Review application | WAKS SOLAR')

@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide max-w-4xl">
        <x-breadcrumb :items="[
            ['label' => 'Departments', 'url' => route('departments.index')],
            ['label' => $department->name, 'url' => route('departments.show', $department->slug)],
            ['label' => 'Review application'],
        ]" />
        <p class="mt-8 text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Shareholder application</p>
        <h1 class="mt-3 font-display text-5xl">Review before submitting</h1>
        <p class="mt-4 max-w-2xl leading-7 text-stone">Confirm the department, company-configured level and approved terms. This application does not itself create a payment or confirm ownership.</p>
    </div>
</section>

<section class="py-10 lg:py-14">
    <div class="container-wide grid items-start gap-8 lg:grid-cols-[minmax(0,1.3fr)_minmax(280px,.7fr)]">
        <div class="space-y-8">
            <x-card>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Application summary</p>
                <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Department</dt>
                        <dd class="mt-1 font-semibold">{{ $department->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Shareholder level</dt>
                        <dd class="mt-1 font-semibold">{{ $offering->shareholderLevel->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Contribution amount</dt>
                        <dd class="mt-1 text-lg font-bold"><x-money :amount-kobo="$offering->amount_kobo" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Applicant</dt>
                        <dd class="mt-1 font-semibold">{{ auth()->user()->name }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wide text-stone">Shareholder ID</dt>
                        <dd class="mt-1 font-semibold">{{ $profile->shareholder_number }}</dd>
                    </div>
                </dl>
                <p class="mt-6 border-t border-warm-border pt-5 text-sm leading-6 text-stone">
                    The amount is not an ownership percentage or unit. Ownership is determined only under the approved allocation rules and recorded separately after review.
                </p>
            </x-card>

            <x-card>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#806840]">Terms {{ $terms->version }}</p>
                <h2 class="mt-3 font-display text-3xl">Approved terms and conditions</h2>
                <div class="mt-5 max-h-[28rem] overflow-y-auto whitespace-pre-line border border-warm-border bg-ivory p-5 text-sm leading-7 text-stone" tabindex="0" aria-label="Approved terms and conditions">
                    {{ $terms->content }}
                </div>
            </x-card>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-8">
            <x-card>
                <h2 class="font-display text-2xl">Submit this application</h2>
                <p class="mt-3 text-sm leading-6 text-stone">Submitting records your selected department, level, amount and acceptance of this terms version. It does not collect money or grant ownership.</p>
                <form method="POST" action="{{ route('applications.store', ['department' => $department->slug, 'offering' => $offering->id]) }}" class="mt-6">
                    @csrf
                    <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
                    <input type="hidden" name="terms_version_id" value="{{ $terms->id }}">
                    <input type="hidden" name="terms_sha256" value="{{ $terms->content_sha256 }}">
                    <label class="flex items-start gap-3 text-sm leading-6">
                        <input type="checkbox" name="terms_accepted" value="1" class="mt-1 h-4 w-4 shrink-0 accent-[#B9975B]" required @checked(old('terms_accepted'))>
                        <span>I have reviewed and accept terms version {{ $terms->version }}.</span>
                    </label>
                    @error('terms_accepted')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                    @error('submission_key')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                    <button type="submit" class="button button-primary mt-6 w-full">Submit application</button>
                </form>
                <a class="mt-4 block text-center text-sm font-bold underline" href="{{ route('departments.show', $department->slug) }}">Return to department</a>
            </x-card>
        </aside>
    </div>
</section>
@endsection
