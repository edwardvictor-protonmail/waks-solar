@extends('layouts.admin')

@section('title', 'Edit department | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide max-w-3xl">
        <x-breadcrumb :items="[['label' => 'Department administration', 'url' => route('admin.departments.index')], ['label' => $department->name]]" />
        <h1 class="mt-8 font-display text-5xl">Edit department</h1>
        <p class="mt-3 leading-7 text-stone">Changes affect this department only. Suspended departments cannot accept new applications.</p>
        <a class="button button-secondary mt-5" href="{{ route('admin.departments.managers.index', $department) }}">Manage department managers</a>
        @include('admin.departments.form', ['department' => $department, 'action' => route('admin.departments.update', $department), 'isUpdate' => true])
        @if($department->status !== 'archived')
            <form method="POST" action="{{ route('admin.departments.archive', $department) }}" class="mt-8 border border-red-200 bg-white p-5" onsubmit="return confirm('Archive this department? Historical records will be retained and public access disabled.')">
                @csrf
                <h2 class="font-display text-2xl">Archive department</h2>
                <p class="mt-2 text-sm text-stone">Archiving stops new applications and removes the public department page without deleting financial, shareholder or application history.</p>
                <label class="mt-4 block text-sm font-bold" for="archive-reason">Reason for archive</label>
                <textarea class="form-control mt-2" id="archive-reason" name="reason" minlength="10" maxlength="2000" required></textarea>
                <button class="button mt-4 border-red-800 bg-red-800 text-white" type="submit">Archive department</button>
            </form>
        @endif
    </div>
</section>
@endsection
