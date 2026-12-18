<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class GrantCompanyAdmin extends Command
{
    protected $signature = 'waks:grant-admin {email : Email address of the existing administrator account}';

    protected $description = 'Grant company administrator access to an existing verified account';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account exists for that email address.');

            return self::FAILURE;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->error('The account email must be verified before administrator access is granted.');

            return self::FAILURE;
        }

        $role = Role::query()->firstOrCreate(
            ['name' => 'company_admin', 'scope' => 'company'],
            ['description' => 'Company-wide administration role.'],
        );

        foreach ([
            'identity.review' => 'Review shareholder identity verification cases.',
            'payments.review' => 'Review provider-verified payment transactions.',
            'ownership.review' => 'Approve or reject shareholder ownership allocations.',
            'certificates.manage' => 'Issue, replace and revoke shareholder certificates.',
        ] as $name => $description) {
            $permission = Permission::firstOrCreate(['name' => $name], ['description' => $description]);
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }

        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->info('Company administrator access granted.');

        return self::SUCCESS;
    }
}
