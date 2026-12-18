<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ShareholderLevel;
use App\Services\MoneyAmount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShareholderLevelAdministrationController extends Controller
{
    public function index(): View
    {
        $levels = ShareholderLevel::query()
            ->with(['changeHistory.actor:id,name'])
            ->withCount(['offerings as offering_count'])
            ->orderBy('amount_kobo')
            ->get();

        return view('admin.share-levels.index', compact('levels'));
    }

    public function update(Request $request, ShareholderLevel $level): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'string', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/'],
            'is_enabled' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $amountKobo = MoneyAmount::toKobo($validated['amount']);

        DB::transaction(function () use ($request, $level, $validated, $amountKobo): void {
            $locked = ShareholderLevel::query()->lockForUpdate()->findOrFail($level->id);
            $fromAmount = $locked->amount_kobo;
            $fromEnabled = $locked->is_enabled;
            $toEnabled = (bool) $validated['is_enabled'];

            if ($fromAmount === $amountKobo && $fromEnabled === $toEnabled) {
                return;
            }

            $locked->update(['amount_kobo' => $amountKobo, 'is_enabled' => $toEnabled]);
            $locked->changeHistory()->create([
                'changed_by' => $request->user()->id,
                'from_amount_kobo' => $fromAmount,
                'to_amount_kobo' => $amountKobo,
                'from_enabled' => $fromEnabled,
                'to_enabled' => $toEnabled,
                'reason' => trim($validated['reason']),
                'changed_at' => now(),
            ]);
            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => 'shareholder_level.updated',
                'auditable_type' => ShareholderLevel::class,
                'auditable_id' => $locked->id,
                'metadata' => [
                    'from_amount_kobo' => $fromAmount,
                    'to_amount_kobo' => $amountKobo,
                    'from_enabled' => $fromEnabled,
                    'to_enabled' => $toEnabled,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        return redirect()->route('admin.share-levels.index')->with('status', 'share-level-updated');
    }
}
