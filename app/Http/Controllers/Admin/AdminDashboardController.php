<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\FinancialReportPublication;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\ShareholderProfile;
use App\Models\SupportTicket;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $pendingApplications = ShareholderApplication::query()
            ->whereIn('status', ['submitted', 'awaiting_payment', 'awaiting_admin_review', 'payment_approved', 'ownership_pending'])
            ->count();

        return view('admin.dashboard', [
            'metrics' => [
                'shareholders' => ShareholderProfile::query()->count(),
                'activeDepartments' => Department::query()->where('status', 'active')->count(),
                'pendingApplications' => $pendingApplications,
                'paymentReviews' => PaymentTransaction::query()
                    ->whereIn('status', ['successful', 'confirmed'])
                    ->whereIn('reconciliation_status', ['pending', 'review_required'])
                    ->whereHas('application', fn ($query) => $query->where('status', 'awaiting_admin_review'))
                    ->count(),
                'ownershipApprovals' => ShareholderApplication::query()->where('status', 'ownership_pending')->count(),
                'issuedCertificates' => Certificate::query()->where('status', 'issued')->count(),
                'reportsAwaitingPublication' => FinancialReportPublication::query()->whereIn('status', ['draft', 'pending_review'])->count(),
                'pendingComplaints' => SupportTicket::query()->whereIn('status', ['open', 'in_progress', 'waiting_on_shareholder'])->count(),
            ],
            'recentActivity' => AuditLog::query()
                ->with('actor:id,name,email')
                ->latest('occurred_at')
                ->limit(12)
                ->get(),
            'recentAnnouncements' => Announcement::query()->with('department:id,name')->latest()->limit(5)->get(),
        ]);
    }
}
