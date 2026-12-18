@extends('layouts.admin')

@section('title', 'Manage departments | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Department administration']]" />
        <div class="mt-8 flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Company administration</p>
                <h1 class="mt-3 font-display text-5xl">Departments</h1>
                <p class="mt-3 text-stone">Manage department pages and publication settings. Department records are retained, not deleted.</p>
            </div>
            <a class="button button-primary" href="{{ route('admin.departments.create') }}">Add department</a>
        </div>

        @if(session('status') === 'department-created' || session('status') === 'department-updated')
            <x-alert class="mt-6" role="status">Department settings saved.</x-alert>
        @endif

        <div class="table-shell mt-8 border border-warm-border bg-white">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-ivory text-xs uppercase tracking-wide text-stone">
                    <tr>
                        <th class="px-5 py-4">Department</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Publication</th>
                        <th class="px-5 py-4"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-warm-border">
                    @forelse($departments as $department)
                        <tr>
                            <td class="px-5 py-4">
                                @if($department->image_path)
                                    <img class="mb-2 h-12 w-20 object-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($department->image_path) }}" alt="">
                                @endif
                                <span class="block font-bold text-ink">{{ $department->name }}</span>
                                <span class="mt-1 block text-xs text-stone">/departments/{{ $department->slug }}</span>
                            </td>
                            <td class="px-5 py-4">{{ \Illuminate\Support\Str::headline($department->status) }}</td>
                            <td class="px-5 py-4">{{ $department->is_published ? 'Published' : 'Unpublished' }}</td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex flex-col items-end gap-2">
                                    <a class="font-bold text-[#806840] underline underline-offset-4" href="{{ route('admin.departments.edit', $department) }}">Edit</a>
                                    <a class="text-xs font-semibold text-stone underline underline-offset-4" href="{{ route('admin.departments.managers.index', $department) }}">Managers</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-stone">No departments have been created.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $departments->links() }}</div>
    </div>
</section>
@endsection
