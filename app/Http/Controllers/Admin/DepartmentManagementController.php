<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentManagementController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()->orderBy('name')->paginate(20);

        return view('admin.departments.index', compact('departments'));
    }

    public function create(): View
    {
        return view('admin.departments.create', ['department' => new Department([
            'status' => 'draft',
            'is_published' => false,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $attributes = $this->validatedAttributes($request);
        if ($request->hasFile('image')) {
            $attributes['image_path'] = $request->file('image')->store('departments', 'public');
        }
        $department = Department::create($attributes);
        $this->audit($request, $department, 'department.created', ['name' => $department->name, 'slug' => $department->slug]);

        return redirect()
            ->route('admin.departments.edit', $department)
            ->with('status', 'department-created');
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $before = $department->only(['name', 'slug', 'description', 'status', 'funding_target_kobo', 'is_published', 'image_path']);
        $attributes = $this->validatedAttributes($request, $department);
        if ($request->hasFile('image')) {
            $attributes['image_path'] = $request->file('image')->store('departments', 'public');
        }
        $attributes['archived_at'] = $attributes['status'] === 'archived'
            ? ($department->archived_at ?? now())
            : null;
        $department->update($attributes);
        $this->audit($request, $department, 'department.updated', [
            'before' => $before,
            'after' => $department->only(array_keys($before)),
            'reason' => $request->filled('reason') ? trim((string) $request->input('reason')) : null,
        ]);

        return redirect()
            ->route('admin.departments.edit', $department)
            ->with('status', 'department-updated');
    }

    public function archive(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $department, $validated): void {
            $locked = Department::query()->lockForUpdate()->findOrFail($department->id);
            if ($locked->status === 'archived') {
                throw ValidationException::withMessages(['department' => 'This department is already archived.']);
            }

            $fromStatus = $locked->status;
            $locked->update(['status' => 'archived', 'is_published' => false, 'archived_at' => now()]);
            $this->audit($request, $locked, 'department.archived', [
                'from_status' => $fromStatus,
                'to_status' => 'archived',
                'reason' => trim($validated['reason']),
            ]);
        });

        return redirect()->route('admin.departments.index')->with('status', 'department-archived');
    }

    private function validatedAttributes(Request $request, ?Department $department = null): array
    {
        $request->merge([
            'slug' => trim((string) $request->input('slug')) !== ''
                ? Str::slug((string) $request->input('slug'))
                : Str::slug((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
                Rule::unique('departments', 'name')->ignore($department?->id),
            ],
            'slug' => [
                'required',
                'string',
                'max:160',
                'alpha_dash',
                Rule::unique('departments', 'slug')->ignore($department?->id),
            ],
            'description' => ['required', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['draft', 'active', 'suspended'])],
            'funding_target' => ['nullable', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'is_published' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'reason' => [
                Rule::requiredIf($department !== null && $request->input('status') !== $department->status),
                'nullable',
                'string',
                'min:10',
                'max:2000',
            ],
        ]);
        $fundingTarget = $validated['funding_target'] ?? null;
        $fundingTargetKobo = null;

        if ($fundingTarget !== null) {
            [$naira, $kobo] = array_pad(explode('.', $fundingTarget, 2), 2, '');
            $fundingTargetKobo = ((int) $naira * 100) + (int) str_pad($kobo, 2, '0');
        }

        return [
            'name' => trim($validated['name']),
            'slug' => $validated['slug'],
            'description' => trim($validated['description']),
            'status' => $validated['status'],
            'funding_target_kobo' => $fundingTargetKobo,
            'is_published' => (bool) ($validated['is_published'] ?? false),
        ];
    }

    private function audit(Request $request, Department $department, string $event, array $metadata): void
    {
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'event' => $event,
            'auditable_type' => Department::class,
            'auditable_id' => $department->id,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'occurred_at' => now(),
        ]);
    }
}
