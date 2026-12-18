<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $administrator = Role::firstOrCreate(
            ['name' => 'company_admin', 'scope' => 'company'],
            ['description' => 'Company-wide administration role.'],
        );

        foreach ([
            'identity.review' => 'Review shareholder identity verification cases.',
            'payments.review' => 'Review provider-verified payment transactions.',
            'ownership.review' => 'Approve or reject shareholder ownership allocations.',
            'certificates.manage' => 'Issue, replace and revoke shareholder certificates.',
            'department.finances.view' => 'View department financial records and reports.',
            'department.finances.manage' => 'Record and review department financial entries.',
            'admin.dashboard.view' => 'Access the company administration dashboard.',
            'shareholders.manage' => 'Search shareholder records and restrict or restore accounts.',
            'share-levels.manage' => 'Manage centrally configured shareholder contribution levels.',
            'support-tickets.manage' => 'Assign and manage shareholder support tickets.',
            'announcements.manage' => 'Create and publish company or department announcements.',
            'financial-reports.manage' => 'Review, approve and publish department financial reports.',
            'department-offerings.manage' => 'Suspend approved department share offerings.',
            'audit-logs.view' => 'Review append-only company administrative audit events.',
        ] as $name => $description) {
            $permission = Permission::firstOrCreate(['name' => $name], ['description' => $description]);
            $administrator->permissions()->syncWithoutDetaching([$permission->id]);
        }

        $departmentFinanceManager = Role::firstOrCreate(
            ['name' => 'department_finance_manager', 'scope' => 'department'],
            ['description' => 'Manage financial records for assigned departments only.'],
        );

        foreach ([
            'department.finances.view',
            'department.finances.manage',
        ] as $name) {
            $permission = Permission::query()->where('name', $name)->firstOrFail();
            $departmentFinanceManager->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }
}
