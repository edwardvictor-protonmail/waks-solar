@extends('layouts.admin')

@section('title', 'Add department | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide max-w-3xl">
        <x-breadcrumb :items="[['label' => 'Department administration', 'url' => route('admin.departments.index')], ['label' => 'Add department']]" />
        <h1 class="mt-8 font-display text-5xl">Add a department</h1>
        <p class="mt-3 leading-7 text-stone">New departments start as drafts and unpublished. Only publish information supplied and approved by the company.</p>
        @include('admin.departments.form', ['department' => $department, 'action' => route('admin.departments.store')])
    </div>
</section>
@endsection
