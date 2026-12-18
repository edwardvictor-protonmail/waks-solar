<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DistributionPolicy;
use App\Services\DistributionPolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DistributionPolicyReviewController extends Controller
{
    public function index(): View
    {
        $policies = DistributionPolicy::query()
            ->with(['department', 'creator', 'approvals.reviewer'])
            ->latest('created_at')
            ->paginate(20);

        return view('admin.distribution-policies.index', compact('policies'));
    }

    public function review(
        Request $request,
        DistributionPolicy $policy,
        DistributionPolicyService $policies,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $policies->review(
            $policy,
            $request->user(),
            $validated['decision'],
            $validated['reason'],
            $request->ip(),
        );

        return redirect()
            ->route('admin.distribution-policies.index')
            ->with('status', 'distribution-policy-reviewed');
    }
}
