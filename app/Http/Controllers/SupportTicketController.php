<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\SupportTicket;
use App\Services\ShareholderNotificationDelivery;
use App\Services\SupportAttachmentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $this->shareholderProfile($request);
        $tickets = $request->user()->supportTickets()
            ->with('department:id,name')
            ->withCount(['messages' => fn ($query) => $query->where('is_internal', false)])
            ->latest('updated_at')
            ->paginate(15);

        return view('support.tickets.index', compact('tickets'));
    }

    public function create(Request $request): View
    {
        $this->shareholderProfile($request);
        $departments = Department::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('support.tickets.create', compact('departments'));
    }

    public function store(Request $request, SupportAttachmentStorage $attachments): RedirectResponse
    {
        $this->shareholderProfile($request);
        $validated = $request->validate([
            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->where('status', 'active'),
            ],
            'subject' => ['required', 'string', 'min:5', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'message' => ['required', 'string', 'min:10', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);
        $paths = [];

        try {
            $ticket = DB::transaction(function () use ($request, $validated, $attachments, &$paths): SupportTicket {
                $ticket = SupportTicket::create([
                    'reference' => 'WST-'.Str::upper((string) Str::ulid()),
                    'user_id' => $request->user()->id,
                    'department_id' => $validated['department_id'] ?? null,
                    'subject' => $validated['subject'],
                    'category' => $validated['category'],
                    'status' => 'open',
                    'priority' => 'normal',
                ]);
                $message = $ticket->messages()->create([
                    'user_id' => $request->user()->id,
                    'body' => $validated['message'],
                    'is_internal' => false,
                ]);
                $paths = $attachments->attach($message, $request->file('attachments', []));
                $ticket->statusHistory()->create([
                    'changed_by' => $request->user()->id,
                    'to_status' => 'open',
                    'reason' => 'Ticket submitted by the shareholder.',
                    'changed_at' => now(),
                ]);

                return $ticket;
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($paths);

            throw $exception;
        }

        app(ShareholderNotificationDelivery::class)->notify(
            $request->user(),
            'Support request received',
            'Your support request has been received and is available in your account.',
            ['type' => 'support_ticket', 'reference' => $ticket->reference],
        );

        return redirect()->route('support.tickets.show', $ticket->reference)->with('status', 'support-ticket-created');
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        $this->authorizeOwner($request, $ticket);
        $ticket->load([
            'department:id,name',
            'messages' => fn ($query) => $query->where('is_internal', false)
                ->with(['user:id,name', 'attachments'])
                ->orderBy('created_at'),
            'statusHistory' => fn ($query) => $query->select([
                'id', 'support_ticket_id', 'from_status', 'to_status', 'changed_at',
            ]),
        ]);

        return view('support.tickets.show', compact('ticket'));
    }

    public function reply(
        Request $request,
        SupportTicket $ticket,
        SupportAttachmentStorage $attachments,
    ): RedirectResponse {
        $this->authorizeOwner($request, $ticket);
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:3', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);
        $paths = [];

        try {
            DB::transaction(function () use ($request, $ticket, $validated, $attachments, &$paths): void {
                $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
                if ($locked->status === 'closed') {
                    throw ValidationException::withMessages([
                        'message' => 'This ticket is closed. Create a new request if you need more help.',
                    ]);
                }

                $message = $locked->messages()->create([
                    'user_id' => $request->user()->id,
                    'body' => $validated['message'],
                    'is_internal' => false,
                ]);
                $paths = $attachments->attach($message, $request->file('attachments', []));

                if (in_array($locked->status, ['waiting_on_shareholder', 'resolved'], true)) {
                    $fromStatus = $locked->status;
                    $locked->update(['status' => 'open', 'closed_at' => null]);
                    $locked->statusHistory()->create([
                        'changed_by' => $request->user()->id,
                        'from_status' => $fromStatus,
                        'to_status' => 'open',
                        'reason' => 'Shareholder replied and reopened the support request.',
                        'changed_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($paths);

            throw $exception;
        }

        return redirect()->route('support.tickets.show', $ticket->reference)->with('status', 'support-reply-sent');
    }

    private function shareholderProfile(Request $request): void
    {
        abort_unless($request->user()->shareholderProfile()->exists(), 404);
    }

    private function authorizeOwner(Request $request, SupportTicket $ticket): void
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 404);
    }
}
