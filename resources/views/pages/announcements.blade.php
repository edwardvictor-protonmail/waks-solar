@extends('layouts.public')
@section('title', 'Announcements | WAKS SOLAR')
@section('content')
<section class="directory-intro section-space">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Announcements']]" />
        <div class="mt-8 max-w-3xl" data-reveal>
            <p class="eyebrow">Official notices</p>
            <h1 class="section-title font-display">Announcements.</h1>
            <p class="mt-5 max-w-2xl text-lg leading-8 text-stone">
                Company and department notices appear here after they have been officially published.
            </p>
        </div>
    </div>
</section>
<section class="announcements-list section-space">
    <div class="container-wide">
        <div class="mx-auto max-w-4xl space-y-5">
            @forelse($announcements as $announcement)
                <article id="announcement-{{ $announcement->id }}" class="glass-panel glass-panel--light announcement-card" data-reveal>
                    <p class="eyebrow">{{ $announcement->department?->name ?? 'WAKS SOLAR' }} <span aria-hidden="true">·</span> {{ \Illuminate\Support\Str::headline($announcement->category ?? 'announcement') }}</p>
                    <h2 class="mt-3 font-display text-3xl leading-tight text-ink sm:text-4xl">{{ $announcement->title }}</h2>
                    <p class="mt-3 text-xs font-semibold uppercase tracking-[0.12em] text-stone">Published {{ $announcement->published_at->format('j M Y') }}</p>
                    <div class="mt-6 whitespace-pre-wrap text-sm leading-7 text-stone">{{ $announcement->body }}</div>
                    @if($announcement->department)
                        <a class="text-link mt-6" href="{{ route('departments.show', $announcement->department->slug) }}">Visit department <span aria-hidden="true">↗</span></a>
                    @endif
                </article>
            @empty
                <x-empty-state title="No approved announcements" text="There are currently no published official announcements." />
            @endforelse
            <div class="pt-4">{{ $announcements->links() }}</div>
        </div>
    </div>
</section>
@endsection
