<?php

namespace App\Services;

use App\Models\Department;
use App\Models\DepartmentOffering;
use Illuminate\Database\Eloquent\Collection;

class PublicDepartmentOfferingService
{
    /**
     * @return Collection<int, DepartmentOffering>
     */
    public function forDepartment(Department $department): Collection
    {
        if (! $department->is_published) {
            return new Collection;
        }

        return $department->offerings()
            ->publiclyAvailable()
            ->with(['shareholderLevel', 'termsVersion', 'allocationRule.currentApproval'])
            ->orderBy('shareholder_level_id')
            ->get()
            ->filter(fn (DepartmentOffering $offering): bool => $offering->termsVersion->hasValidContentDigest()
                && $offering->allocationRule->isCurrentlyApproved());
    }

    public function findForDepartment(Department $department, int $offeringId): ?DepartmentOffering
    {
        return $this->forDepartment($department)->firstWhere('id', $offeringId);
    }
}
