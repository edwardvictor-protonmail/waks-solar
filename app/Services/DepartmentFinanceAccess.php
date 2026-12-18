<?php

namespace App\Services;

use App\Models\Department;
use App\Models\DepartmentManagerAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DepartmentFinanceAccess
{
    public function canView(User $user, Department $department): bool
    {
        return $this->isCompanyAdministrator($user)
            || $this->hasActiveDepartmentPermission($user, $department, 'department.finances.view');
    }

    public function canManage(User $user, Department $department): bool
    {
        return $this->isCompanyAdministrator($user)
            || $this->hasActiveDepartmentPermission($user, $department, 'department.finances.manage');
    }

    public function isCompanyAdministrator(User $user): bool
    {
        return $user->roles()
            ->where('name', 'company_admin')
            ->where('scope', 'company')
            ->exists();
    }

    public function departmentsFor(User $user): Builder
    {
        if ($this->isCompanyAdministrator($user)) {
            return Department::query();
        }

        return Department::query()->whereHas('managerAssignments', fn (Builder $assignmentQuery) => $assignmentQuery
            ->where('user_id', $user->id)
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $dates) => $dates->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->whereHas('role', fn (Builder $roleQuery) => $roleQuery
                ->where('scope', 'department')
                ->whereHas('permissions', fn (Builder $permissionQuery) => $permissionQuery->where('name', 'department.finances.view'))));
    }

    private function hasActiveDepartmentPermission(
        User $user,
        Department $department,
        string $permission,
    ): bool {
        return DepartmentManagerAssignment::query()
            ->where('user_id', $user->id)
            ->where('department_id', $department->id)
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->whereHas('role', fn ($query) => $query
                ->where('scope', 'department')
                ->whereHas('permissions', fn ($permissionQuery) => $permissionQuery->where('name', $permission)))
            ->exists();
    }
}
