@extends('layouts.admin')

@section('title', 'Department managers | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide max-w-4xl">
        <x-breadcrumb :items="[['label' => 'Department administration', 'url' => route('admin.departments.index')], ['label' => $department->name, 'url' => route('admin.departments.edit', $department)], ['label' => 'Managers']]" />
        <p class="mt-8 text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Department access control</p>
        <h1 class="mt-3 font-display text-5xl">{{ $department->name }} managers</h1>
        <p class="mt-3 max-w-2xl leading-7 text-stone">Managers can view and manage finance records only for departments assigned to them. New entries require a different authorized reviewer.</p>

        @if(in_array(session('status'), ['department-manager-assigned', 'department-manager-revoked'], true))
            <x-alert class="mt-6">Department manager assignment updated.</x-alert>
        @endif

        <x-card class="mt-8">
            <h2 class="font-display text-2xl">Assign a verified account</h2>
            <form method="POST" action="{{ route('admin.departments.managers.store', $department) }}" class="mt-5 grid gap-4 sm:grid-cols-2 sm:items-end">
                @csrf
                <div>
                    <label class="mb-2 block text-sm font-bold" for="email">Account email</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                    @error('email')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="assignment-reason">Reason for assignment</label>
                    <input class="form-control" id="assignment-reason" name="reason" minlength="10" maxlength="2000" required>
                </div>
                <button class="button button-primary sm:col-span-2" type="submit">Assign finance manager</button>
            </form>
        </x-card>

        <div class="mt-8 space-y-3">
            @forelse($assignments as $assignment)
                <article class="card flex flex-wrap items-center justify-between gap-4 p-5">
                    <div>
                        <h2 class="font-semibold">{{ $assignment->user->name }}</h2>
                        <p class="mt-1 text-sm text-stone">{{ $assignment->user->email }} · {{ $assignment->role->name }}</p>
                        <p class="mt-1 text-xs text-stone">Assigned {{ $assignment->starts_at?->format('j M Y') }}{{ $assignment->ends_at ? ' · ended '.$assignment->ends_at->format('j M Y') : ' · active' }}</p>
                    </div>
                    @if($assignment->ends_at === null)
                        <form method="POST" action="{{ route('admin.departments.managers.revoke', [$department, $assignment]) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('DELETE')
                            <input class="form-control max-w-xs" name="reason" minlength="10" maxlength="2000" placeholder="Reason for ending access" required>
                            <button class="button button-secondary" type="submit">End assignment</button>
                        </form>
                    @else
                        <x-status-badge>Ended</x-status-badge>
                    @endif
                </article>
            @empty
                <x-card><x-empty-state title="No managers assigned" text="Assign a verified staff account to grant access to this department’s financial workspace." /></x-card>
            @endforelse
        </div>
    </div>
</section>
@endsection
