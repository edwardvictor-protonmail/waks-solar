<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentReviewController extends Controller
{
    public function index(): View
    {
        $payments = PaymentTransaction::query()
            ->whereIn('status', ['successful', 'confirmed'])
            ->whereIn('reconciliation_status', ['pending', 'review_required'])
            ->whereHas('application', fn ($query) => $query->where('status', 'awaiting_admin_review'))
            ->with([
                'application.shareholderProfile.user',
                'application.department',
                'application.shareholderLevel',
                'providerEvents' => fn ($query) => $query->orderBy('received_at')->orderBy('id'),
            ])
            ->latest()
            ->paginate(20);

        return view('admin.payment-reviews.index', compact('payments'));
    }

    public function review(
        Request $request,
        PaymentTransaction $payment,
        PaymentReviewService $reviews,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $reviews->review(
            $payment,
            $request->user(),
            $validated['decision'],
            $validated['reason'],
            $request->ip(),
        );

        return redirect()
            ->route('admin.payment-reviews.index')
            ->with('status', 'payment-review-'.$validated['decision']);
    }
}
