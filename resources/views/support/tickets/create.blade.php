@extends('layouts.shareholder')
@section('title', 'Create support request | WAKS SOLAR')
@section('content')
<section class="mx-auto max-w-3xl">
    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Private support</p>
    <h1 class="mt-2 font-display text-5xl">Create a support request</h1>
    <p class="mt-3 text-stone">Your message and files are private to you and authorized support staff.</p>
    <x-card class="mt-6">
        <form method="POST" action="{{ route('support.tickets.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-bold" for="subject">Subject</label>
                <input class="form-control" id="subject" name="subject" required minlength="5" maxlength="180" value="{{ old('subject') }}">
                @error('subject')<p class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-bold" for="category">Issue type</label>
                    <select class="form-control" id="category" name="category" required>
                        @foreach(['general' => 'General', 'account' => 'Account', 'application' => 'Application', 'payment' => 'Payment', 'ownership' => 'Ownership', 'other' => 'Other'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', 'general') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-bold" for="department_id">Department (optional)</label>
                    <select class="form-control" id="department_id" name="department_id">
                        <option value="">Company support</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-bold" for="message">Describe your issue</label>
                <textarea class="form-control min-h-40" id="message" name="message" required minlength="10" maxlength="10000">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-bold" for="attachments">Attachments (optional)</label>
                <input class="form-control" id="attachments" name="attachments[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png">
                <p class="mt-1 text-xs text-stone">Up to five PDF or image files; 8 MB maximum per file.</p>
                @error('attachments.*')<p class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3">
                <button class="button button-primary" type="submit">Submit request</button>
                <a class="button button-secondary" href="{{ route('support.tickets.index') }}">Cancel</a>
            </div>
        </form>
    </x-card>
</section>
@endsection
