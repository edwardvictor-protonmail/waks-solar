<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DepartmentOffering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentOfferingAdministrationController extends Controller
{
    public function index(): View
    {
        $offerings = DepartmentOffering::query()
            ->with(['department:id,name,slug', 'shareholderLevel:id,name,amount_kobo,currency', 'termsVersion:id,version', 'allocationRule:id,version'])
            ->withCount('applications')
            ->whereIn('status', ['approved', 'suspended'])
            ->latest('updated_at')
            ->paginate(20);

        return view('admin.department-offerings.index', compact('offerings'));
    }

    public function suspend(Request $request, DepartmentOffering $offering): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $offering, $validated): void {
            $locked = DepartmentOffering::query()->lockForUpdate()->findOrFail($offering->id);

            if ($locked->status !== 'approved' || ! $locked->is_public) {
                throw ValidationException::withMessages([
                    'offering' => 'Only a currently published approved offering can be suspended.',
                ]);
            }

            $locked->update(['status' => 'suspended', 'is_public' => false]);
            $locked->statusHistory()->create([
                'changed_by' => $request->user()->id,
                'from_status' => 'approved',
                'to_status' => 'suspended',
                'from_public' => true,
                'to_public' => false,
                'reason' => trim($validated['reason']),
                'changed_at' => now(),
            ]);
            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => 'department_offering.suspended',
                'auditable_type' => DepartmentOffering::class,
                'auditable_id' => $locked->id,
                'metadata' => [
                    'department_id' => $locked->department_id,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        return redirect()->route('admin.department-offerings.index')->with('status', 'department-offering-suspended');
    }
}
