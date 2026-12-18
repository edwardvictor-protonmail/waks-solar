@extends('layouts.admin')
@section('title', 'Edit announcement draft | WAKS SOLAR')
@section('content')
<section class="mx-auto max-w-3xl">
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Official communications</p>
    <h1 class="mt-2 font-display text-4xl">Edit announcement draft</h1>
    <x-card class="mt-6">
        <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="mb-1 block text-sm font-bold" for="department_id">Audience</label>
                <select class="form-control" id="department_id" name="department_id">
                    <option value="">Company-wide</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" @selected((int) old('department_id', $announcement->department_id) === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-bold" for="category">Type</label>
                <select class="form-control" id="category" name="category">
                    <option value="announcement" @selected(old('category', $announcement->category) === 'announcement')>Announcement</option>
                    <option value="development_update" @selected(old('category', $announcement->category) === 'development_update')>Development update</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-bold" for="title">Title</label>
                <input class="form-control" id="title" name="title" maxlength="180" required value="{{ old('title', $announcement->title) }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-bold" for="body">Official notice</label>
                <textarea class="form-control min-h-48" id="body" name="body" minlength="20" maxlength="10000" required>{{ old('body', $announcement->body) }}</textarea>
            </div>
            <div class="flex gap-3">
                <button class="button button-primary" type="submit">Save draft</button>
                <a class="button button-secondary" href="{{ route('admin.announcements.index') }}">Cancel</a>
            </div>
        </form>
    </x-card>
</section>
@endsection
