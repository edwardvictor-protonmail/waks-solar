@extends('layouts.shareholder')

@section('title', 'My applications | WAKS SOLAR')

@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Shareholder account</p>
        <h1 class="mt-3 font-display text-5xl">My applications</h1>
        <p class="mt-4 max-w-2xl leading-7 text-stone">Review department applications and their current status. Each application is separate from payment and ownership approval.</p>
    </div>
</section>

<section class="py-10 lg:py-14">
    <div class="container-wide">
        @if(session('status'))
            <x-alert title="Application update" class="mb-6">{{ session('status') }}</x-alert>
        @endif
        <x-card>
            @forelse($applications as $application)
                <article class="flex flex-col justify-between gap-4 border-b border-warm-border py-5 first:pt-0 last:border-b-0 last:pb-0 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-xs font-semibold text-stone">{{ $application->reference }}</p>
                        <h2 class="mt-1 font-display text-2xl">{{ $application->department->name }}</h2>
                        <p class="mt-1 text-sm text-stone">{{ $application->shareholderLevel->name }} · <x-money :amount-kobo="$application->amount_kobo" /></p>
                    </div>
                    <div class="flex items-center gap-4">
                        <x-status-badge>{{ \App\Enums\ShareholderApplicationStatus::label($application->status) }}</x-status-badge>
                        <a class="button button-quiet" href="{{ route('applications.show', $application->reference) }}">View application</a>
                    </div>
                </article>
            @empty
                <x-empty-state
                    title="No applications yet"
                    text="When you submit an application for an approved department offering, it will appear here."
                />
            @endforelse
            @if($applications->hasPages())
                <div class="mt-6 border-t border-warm-border pt-5">{{ $applications->links() }}</div>
            @endif
        </x-card>
    </div>
</section>
@endsection
