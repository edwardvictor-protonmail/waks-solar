@extends('layouts.public')

@section('title', 'Assigned department dashboards | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Department finance workspace</p>
        <h1 class="mt-3 font-display text-5xl">Assigned departments</h1>
        <p class="mt-3 max-w-2xl leading-7 text-stone">Only departments assigned to your active finance role are listed here.</p>

        <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse($departments as $department)
                <article class="card p-6">
                    <p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ \Illuminate\Support\Str::headline($department->status) }}</p>
                    <h2 class="mt-2 font-display text-2xl">{{ $department->name }}</h2>
                    <p class="mt-3 line-clamp-3 text-sm leading-6 text-stone">{{ $department->description }}</p>
                    <a class="button button-secondary mt-5" href="{{ route('departments.dashboard', $department->slug) }}">Open dashboard</a>
                </article>
            @empty
                <div class="md:col-span-2 xl:col-span-3">
                    <x-card><x-empty-state title="No department assignments" text="Ask a company administrator to assign your verified account to a department finance role." /></x-card>
                </div>
            @endforelse
        </div>
        @if($departments->hasPages())
            <div class="mt-6">{{ $departments->links() }}</div>
        @endif
    </div>
</section>
@endsection
