<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Announcement;
use App\Models\FinancialReportPublication;
use App\Models\ShareholderProfile;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification as LaravelDatabaseNotification;
use Illuminate\View\View;

class ShareholderNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $notifications = $request->user()->notifications()
            ->latest('created_at')
            ->paginate(15);

        foreach ($notifications as $notification) {
            $notification->setAttribute('action_url', $this->destination($notification, $profile));
        }

        return view('shareholder.notifications', [
            'notifications' => $notifications,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $destination = $this->destination($record, $profile);

        if ($record->read_at === null) {
            $record->markAsRead();
        }

        return $destination
            ? redirect()->to($destination)
            : redirect()->route('shareholder.dashboard.notifications')->with('status', 'notification-read');
    }

    private function destination(LaravelDatabaseNotification $notification, ShareholderProfile $profile): ?string
    {
        $actionType = data_get($notification->data, 'action.type');
        $actionId = data_get($notification->data, 'action.id');

        if ($actionType === 'profile') {
            return route('profile.show');
        }

        if ($actionType === 'application') {
            $reference = data_get($notification->data, 'action.reference');
            if (is_string($reference)
                && $profile->applications()->where('reference', $reference)->exists()) {
                return route('applications.show', $reference);
            }
        }

        if ($actionType === 'certificate'
            && (is_int($actionId) || (is_string($actionId) && ctype_digit($actionId)))
            && Certificate::query()
                ->whereKey((int) $actionId)
                ->whereHas('ownershipRecord', fn ($query) => $query->where('shareholder_profile_id', $profile->id))
                ->exists()) {
            return route('shareholder.dashboard.certificates').'#certificate-'.(int) $actionId;
        }

        if ($actionType === 'payment'
            && is_string(data_get($notification->data, 'action.reference'))
            && $profile->applications()
                ->whereHas('paymentTransactions', fn ($query) => $query->where('reference', data_get($notification->data, 'action.reference')))
                ->exists()) {
            return route('shareholder.dashboard.payments');
        }

        if ($actionType === 'support_ticket') {
            $reference = data_get($notification->data, 'action.reference');
            if (is_string($reference) && SupportTicket::query()
                ->where('reference', $reference)
                ->where('user_id', $profile->user_id)
                ->exists()) {
                return route('support.tickets.show', $reference);
            }
        }

        if ($actionType === 'announcement'
            && (is_int($actionId) || (is_string($actionId) && ctype_digit($actionId)))) {
            $announcement = Announcement::query()->publiclyPublished()
                ->whereKey((int) $actionId)
                ->where(function ($query): void {
                    $query->whereNull('department_id')
                        ->orWhereHas('department', fn ($department) => $department
                            ->where('is_published', true)
                            ->where('status', 'active'));
                })
                ->first();

            if ($announcement !== null) {
                return route('announcements').'#announcement-'.$announcement->id;
            }
        }

        if ($actionType === 'financial_report'
            && (is_int($actionId) || (is_string($actionId) && ctype_digit($actionId)))) {
            $report = FinancialReportPublication::query()->publiclyPublished()
                ->whereKey((int) $actionId)
                ->whereHas('department', fn ($department) => $department
                    ->where('is_published', true)
                    ->where('status', 'active'))
                ->first();

            if ($report !== null) {
                return route('departments.reports.download', [$report->department->slug, $report]);
            }
        }

        if ($actionType === 'distribution') {
            return route('shareholder.dashboard.distributions');
        }

        $applicationReference = data_get($notification->data, 'application_reference');
        if (is_string($applicationReference)
            && $profile->applications()->where('reference', $applicationReference)->exists()) {
            return route('applications.show', $applicationReference);
        }

        $certificateId = data_get($notification->data, 'certificate_id');
        if ((is_int($certificateId) || (is_string($certificateId) && ctype_digit($certificateId)))
            && Certificate::query()
                ->whereKey((int) $certificateId)
                ->whereHas('ownershipRecord', fn ($query) => $query->where('shareholder_profile_id', $profile->id))
                ->exists()) {
            return route('shareholder.dashboard.certificates').'#certificate-'.(int) $certificateId;
        }

        return null;
    }
}
