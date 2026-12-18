<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\DistributionPolicyService;
use App\Services\DistributionRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentDistributionPolicyController extends Controller
{
    public function index(
        Department $department,
        DistributionRecordService $distributions,
    ): View {
        return view('departments.distribution-policies', [
            'department' => $department,
            'policies' => $department->distributionPolicies()
                ->with(['creator', 'approvals.reviewer'])
                ->latest('version')
                ->paginate(12),
            'currentPolicy' => $distributions->currentPolicy($department),
        ]);
    }

    public function store(
        Request $request,
        Department $department,
        DistributionPolicyService $policies,
    ): RedirectResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'policy_text' => ['required', 'string', 'min:20', 'max:20000'],
            'effective_at' => ['required', 'date'],
        ]);
        $policy = $policies->propose(
            $department,
            $request->user(),
            $validated['title'],
            $validated['policy_text'],
            $validated['effective_at'],
        );

        return redirect()
            ->route('departments.dashboard.distribution-policies', $department->slug)
            ->with('status', 'distribution-policy-proposed')
            ->with('policy-version', $policy->version);
    }
}
