@extends('layouts.admin')
@section('title', 'Announcements | WAKS SOLAR')
@section('content')
<section>
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Official communications</p>
    <h1 class="mt-2 font-display text-5xl">Announcements</h1>
    <div class="mt-6 grid gap-6 xl:grid-cols-[.8fr_1.2fr]">
        <x-card>
            <h2 class="font-display text-2xl">Create a draft</h2>
            <form method="POST" action="{{ route('admin.announcements.store') }}" class="mt-4 space-y-4">@csrf
                <div><label class="mb-1 block text-sm font-bold" for="department_id">Audience</label><select class="form-control" id="department_id" name="department_id"><option value="">Company-wide</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select></div>
                <div><label class="mb-1 block text-sm font-bold" for="category">Type</label><select class="form-control" id="category" name="category"><option value="announcement">Announcement</option><option value="development_update">Development update</option></select></div>
                <div><label class="mb-1 block text-sm font-bold" for="title">Title</label><input class="form-control" id="title" name="title" maxlength="180" required></div>
                <div><label class="mb-1 block text-sm font-bold" for="body">Official notice</label><textarea class="form-control min-h-40" id="body" name="body" minlength="20" maxlength="10000" required></textarea></div>
                <button class="button button-primary" type="submit">Save draft</button>
            </form>
        </x-card>
        <section>
            <h2 class="font-display text-2xl">Publication history</h2>
            <div class="mt-4 space-y-3">
                @forelse($announcements as $announcement)
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-[#806840]">{{ $announcement->department?->name ?? 'Company-wide' }} · {{ \Illuminate\Support\Str::headline($announcement->category ?? 'announcement') }}</p><h3 class="mt-1 font-display text-xl">{{ $announcement->title }}</h3><p class="mt-1 text-xs text-stone">{{ $announcement->created_at->format('j M Y') }} · by {{ $announcement->creator?->name ?? 'Former administrator' }}</p></div><x-status-badge>{{ \Illuminate\Support\Str::headline($announcement->status) }}</x-status-badge></div>
                        <p class="mt-3 line-clamp-3 whitespace-pre-wrap text-sm leading-6 text-stone">{{ $announcement->body }}</p>
                        @if($announcement->status === 'draft')
                            <a class="mt-4 inline-flex text-sm font-bold text-[#806840] underline underline-offset-4" href="{{ route('admin.announcements.edit', $announcement) }}">Edit draft</a>
                        @endif
                        @if($announcement->status === 'published' || $announcement->status === 'scheduled')
                            <form method="POST" action="{{ route('admin.announcements.unpublish', $announcement) }}" class="mt-4 border-t border-warm-border pt-3" onsubmit="return confirm('Withdraw this public notice?')">@csrf<label class="mb-2 block text-xs font-bold" for="unpublish-reason-{{ $announcement->id }}">Reason to withdraw</label><textarea class="form-control mb-2" id="unpublish-reason-{{ $announcement->id }}" name="reason" minlength="10" maxlength="2000" required></textarea><button class="text-sm font-bold text-red-800 underline" type="submit">Unpublish</button></form>
                        @elseif(in_array($announcement->status, ['draft', 'unpublished'], true))
                            <form method="POST" action="{{ route('admin.announcements.publish', $announcement) }}" class="mt-4 border-t border-warm-border pt-3">@csrf<label class="mb-2 block text-xs font-bold" for="publish-reason-{{ $announcement->id }}">Publication approval reason</label><textarea class="form-control mb-3" id="publish-reason-{{ $announcement->id }}" name="reason" minlength="10" maxlength="2000" required></textarea><label class="mb-2 block text-xs font-bold" for="publish-at-{{ $announcement->id }}">Publish at (optional)</label><input class="form-control mb-3" id="publish-at-{{ $announcement->id }}" name="publish_at" type="datetime-local"><button class="button button-primary" type="submit">Approve & publish</button></form>
                        @endif
                        @if($announcement->status !== 'archived')
                            <form method="POST" action="{{ route('admin.announcements.archive', $announcement) }}" class="mt-4 border-t border-warm-border pt-3" onsubmit="return confirm('Archive this notice? Historical content will be retained.')">@csrf<label class="mb-2 block text-xs font-bold" for="archive-reason-{{ $announcement->id }}">Reason to archive</label><textarea class="form-control mb-2" id="archive-reason-{{ $announcement->id }}" name="reason" minlength="10" maxlength="2000" required></textarea><button class="text-sm font-bold text-red-800 underline" type="submit">Archive</button></form>
                        @endif
                    </x-card>
                @empty
                    <x-empty-state title="No announcements yet" text="Create a draft to prepare an official notice." />
                @endforelse
            </div>
            <div class="mt-5">{{ $announcements->links() }}</div>
        </section>
    </div>
</section>
@endsection
