<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\ShareholderNotificationDelivery;
use App\Services\SupportAttachmentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SupportTicketAdministrationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['open', 'in_progress', 'waiting_on_shareholder', 'resolved', 'closed'])],
        ]);
        $tickets = SupportTicket::query()
            ->with(['user:id,name,email', 'department:id,name', 'assignee:id,name'])
            ->withCount('messages')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $term = '%'.$search.'%';
                $query->where(fn ($query) => $query->where('reference', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $administrators = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'company_admin')->where('scope', 'company'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.support-tickets.index', compact('tickets', 'administrators', 'filters'));
    }

    public function update(
        Request $request,
        SupportTicket $ticket,
        SupportAttachmentStorage $attachments,
        ShareholderNotificationDelivery $notifications,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'waiting_on_shareholder', 'resolved', 'closed'])],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'message' => ['nullable', 'string', 'min:3', 'max:10000', 'required_with:attachments'],
            'is_internal' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);
        if ($request->hasFile('attachments') && empty($validated['message'])) {
            throw ValidationException::withMessages([
                'message' => 'Add a reply before attaching files.',
            ]);
        }

        $paths = [];
        $statusChanged = false;
        try {
            DB::transaction(function () use ($request, $ticket, $validated, $attachments, &$paths, &$statusChanged): void {
                $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
                $fromStatus = $locked->status;
                $assignedTo = isset($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
                if ($assignedTo !== null && ! User::query()->whereKey($assignedTo)
                    ->whereHas('roles', fn ($query) => $query->where('name', 'company_admin')->where('scope', 'company'))
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'assigned_to' => 'Support tickets may only be assigned to a company administrator.',
                    ]);
                }
                $locked->update([
                    'status' => $validated['status'],
                    'priority' => $validated['priority'],
                    'assigned_to' => $assignedTo,
                    'closed_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? ($locked->closed_at ?? now()) : null,
                ]);
                $statusChanged = $fromStatus !== $locked->status;
                $locked->statusHistory()->create([
                    'changed_by' => $request->user()->id,
                    'assigned_to' => $assignedTo,
                    'from_status' => $fromStatus,
                    'to_status' => $validated['status'],
                    'reason' => trim($validated['reason']),
                    'changed_at' => now(),
                ]);

                if (! empty($validated['message'])) {
                    $message = $locked->messages()->create([
                        'user_id' => $request->user()->id,
                        'body' => $validated['message'],
                        'is_internal' => (bool) ($validated['is_internal'] ?? false),
                    ]);
                    $paths = $attachments->attach($message, $request->file('attachments', []));
                }

                AuditLog::create([
                    'actor_id' => $request->user()->id,
                    'event' => 'support_ticket.updated',
                    'auditable_type' => SupportTicket::class,
                    'auditable_id' => $locked->id,
                    'metadata' => [
                        'from_status' => $fromStatus,
                        'to_status' => $locked->status,
                        'priority' => $locked->priority,
                        'assigned_to' => $locked->assigned_to,
                        'reason' => trim($validated['reason']),
                    ],
                    'ip_address' => $request->ip(),
                    'occurred_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($paths);

            throw $exception;
        }

        if (($statusChanged || ! empty($validated['message']) && ! ($validated['is_internal'] ?? false))
            && $ticket->user_id !== null) {
            $ticket->loadMissing('user');
            $notifications->notify(
                $ticket->user,
                'Support request updated',
                'There is a new update to your support request. Sign in to view the conversation.',
                ['type' => 'support_ticket', 'reference' => $ticket->reference],
            );
        }

        return redirect()->route('admin.support-tickets.index')->with('status', 'support-ticket-updated');
    }
}
