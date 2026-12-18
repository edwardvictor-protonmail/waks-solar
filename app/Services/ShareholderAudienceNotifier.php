<?php

namespace App\Services;

use App\Models\User;

class ShareholderAudienceNotifier
{
    public function __construct(private readonly ShareholderNotificationDelivery $notifications) {}

    public function notifyDepartment(
        int $departmentId,
        string $title,
        string $message,
        array $action,
    ): void {
        $recipients = User::query()
            ->whereHas('shareholderProfile', function ($profile) use ($departmentId): void {
                $profile->where('status', '!=', 'suspended')
                    ->where(function ($activity) use ($departmentId): void {
                        $activity->whereHas('applications', fn ($query) => $query->where('department_id', $departmentId))
                            ->orWhereHas('ownershipRecords', fn ($query) => $query
                                ->where('department_id', $departmentId)
                                ->where('status', 'approved'));
                    });
            })
            ->select('users.*')
            ->orderBy('users.id');

        $recipients->chunkById(100, function ($users) use ($title, $message, $action): void {
            foreach ($users as $user) {
                $this->notifications->notify($user, $title, $message, $action);
            }
        });
    }

    public function notifyDepartmentOwners(
        int $departmentId,
        string $title,
        string $message,
        array $action,
    ): void {
        User::query()
            ->whereHas('shareholderProfile', function ($profile) use ($departmentId): void {
                $profile->where('status', '!=', 'suspended')
                    ->whereHas('ownershipRecords', fn ($query) => $query
                        ->where('department_id', $departmentId)
                        ->where('status', 'approved'));
            })
            ->select('users.*')
            ->orderBy('users.id')
            ->chunkById(100, function ($users) use ($title, $message, $action): void {
                foreach ($users as $user) {
                    $this->notifications->notify($user, $title, $message, $action);
                }
            });
    }

    public function notifyCompanyShareholders(
        string $title,
        string $message,
        array $action,
    ): void {
        User::query()
            ->whereHas('shareholderProfile', fn ($profile) => $profile->where('status', '!=', 'suspended'))
            ->select('users.*')
            ->orderBy('users.id')
            ->chunkById(100, function ($users) use ($title, $message, $action): void {
                foreach ($users as $user) {
                    $this->notifications->notify($user, $title, $message, $action);
                }
            });
    }
}
