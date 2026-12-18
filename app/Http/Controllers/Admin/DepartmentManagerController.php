<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DepartmentManagerAssignment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentManagerController extends Controller
{
    public function index(Department $department): View
    {
        $role = Role::query()
            ->where('name', 'department_finance_manager')
            ->where('scope', 'department')
            ->firstOrFail();
        $assignments = $department->managerAssignments()
            ->with(['user', 'role', 'assigner'])
            ->latest('starts_at')
            ->get();

        return view('admin.departments.managers', compact('department', 'role', 'assignments'));
    }

    public function store(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255', 'exists:users,email'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $user = User::query()->where('email', mb_strtolower($validated['email']))->firstOrFail();

        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => 'The department manager must have a verified email address.',
            ]);
        }

        $role = Role::query()
            ->where('name', 'department_finance_manager')
            ->where('scope', 'department')
            ->firstOrFail();

        DB::transaction(function () use ($department, $user, $role, $request, $validated): void {
            Department::query()->lockForUpdate()->findOrFail($department->id);
            $alreadyAssigned = $department->managerAssignments()
                ->where('user_id', $user->id)
                ->where('role_id', $role->id)
                ->where('starts_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->exists();

            if ($alreadyAssigned) {
                throw ValidationException::withMessages([
                    'email' => 'This account is already assigned as a finance manager for this department.',
                ]);
            }

            $assignment = $department->managerAssignments()->create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'assigned_by' => $request->user()->id,
                'starts_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => 'department.manager.assigned',
                'auditable_type' => DepartmentManagerAssignment::class,
                'auditable_id' => $assignment->id,
                'metadata' => [
                    'department_id' => $department->id,
                    'assigned_user_id' => $user->id,
                    'role_id' => $role->id,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.departments.managers.index', $department)
            ->with('status', 'department-manager-assigned');
    }

    public function revoke(Request $request, Department $department, DepartmentManagerAssignment $assignment): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $assignment = $department->managerAssignments()->whereKey($assignment->id)->firstOrFail();

        if ($assignment->ends_at !== null) {
            throw ValidationException::withMessages([
                'assignment' => 'This manager assignment has already ended.',
            ]);
        }

        DB::transaction(function () use ($request, $department, $assignment, $validated): void {
            $lockedAssignment = DepartmentManagerAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $lockedAssignment->update(['ends_at' => now()]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => 'department.manager.assignment_ended',
                'auditable_type' => DepartmentManagerAssignment::class,
                'auditable_id' => $lockedAssignment->id,
                'metadata' => [
                    'department_id' => $department->id,
                    'assigned_user_id' => $lockedAssignment->user_id,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.departments.managers.index', $department)
            ->with('status', 'department-manager-revoked');
    }
}
