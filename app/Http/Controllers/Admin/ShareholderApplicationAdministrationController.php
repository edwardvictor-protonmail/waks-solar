<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShareholderApplication;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShareholderApplicationAdministrationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in([
                'draft', 'submitted', 'awaiting_payment', 'awaiting_admin_review', 'payment_approved',
                'ownership_pending', 'ownership_approved', 'rejected', 'cancelled',
            ])],
        ]);
        $applications = ShareholderApplication::query()
            ->with([
                'shareholderProfile.user:id,name,email',
                'department:id,name',
                'shareholderLevel:id,name',
                'paymentTransactions' => fn ($query) => $query->latest()->limit(1),
                'ownershipRecord:id,shareholder_application_id,status',
            ])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $term = '%'.$search.'%';
                $query->where(fn ($query) => $query->where('reference', 'like', $term)
                    ->orWhere('shareholder_number_snapshot', 'like', $term)
                    ->orWhere('applicant_name_snapshot', 'like', $term)
                    ->orWhereHas('shareholderProfile.user', fn ($user) => $user->where('email', 'like', $term)));
            })
            ->latest('submitted_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.applications.index', compact('applications', 'filters'));
    }
}
