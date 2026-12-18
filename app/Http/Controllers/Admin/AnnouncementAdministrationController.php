<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Department;
use App\Services\ScheduledAnnouncementPublisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementAdministrationController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->with(['department:id,name', 'creator:id,name', 'approver:id,name'])
            ->latest()
            ->paginate(20);
        $departments = Department::query()->where('status', '!=', 'archived')->orderBy('name')->get(['id', 'name']);

        return view('admin.announcements.index', compact('announcements', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->whereIn('status', ['draft', 'active', 'suspended']),
            ],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'body' => ['required', 'string', 'min:20', 'max:10000'],
            'category' => ['required', Rule::in(['announcement', 'development_update'])],
        ]);
        $announcement = Announcement::create([
            ...$validated,
            'created_by' => $request->user()->id,
            'status' => 'draft',
            'is_public' => false,
        ]);
        $this->audit($request, $announcement, 'announcement.created', ['department_id' => $announcement->department_id]);

        return redirect()->route('admin.announcements.index')->with('status', 'announcement-created');
    }

    public function edit(Announcement $announcement): View
    {
        abort_unless($announcement->status === 'draft', 404);
        $departments = Department::query()->where('status', '!=', 'archived')->orderBy('name')->get(['id', 'name']);

        return view('admin.announcements.edit', compact('announcement', 'departments'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($announcement->status === 'draft', 404);
        $validated = $request->validate([
            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->whereIn('status', ['draft', 'active', 'suspended']),
            ],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'body' => ['required', 'string', 'min:20', 'max:10000'],
            'category' => ['required', Rule::in(['announcement', 'development_update'])],
        ]);

        DB::transaction(function () use ($request, $announcement, $validated): void {
            $locked = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            abort_unless($locked->status === 'draft', 404);
            $locked->update($validated);
            $this->audit($request, $locked, 'announcement.draft_updated', [
                'department_id' => $locked->department_id,
            ]);
        });

        return redirect()->route('admin.announcements.index')->with('status', 'announcement-updated');
    }

    public function publish(
        Request $request,
        Announcement $announcement,
        ScheduledAnnouncementPublisher $publisher,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'publish_at' => ['nullable', 'date', 'after:now'],
        ]);

        DB::transaction(function () use ($request, $announcement, $validated): void {
            $locked = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            abort_unless(in_array($locked->status, ['draft', 'unpublished'], true), 422, 'Only draft or unpublished notices can be published.');
            if ($locked->department_id !== null) {
                abort_unless(Department::query()->whereKey($locked->department_id)->where('status', 'active')->exists(), 422, 'The department must be active before publication.');
            }

            $scheduledFor = isset($validated['publish_at']) ? now()->parse($validated['publish_at']) : null;
            $isScheduled = $scheduledFor !== null && $scheduledFor->isFuture();
            $locked->update([
                'status' => $isScheduled ? 'scheduled' : 'published',
                'is_public' => ! $isScheduled,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'published_at' => $isScheduled ? null : now(),
                'scheduled_for' => $scheduledFor,
                'notifications_sent_at' => null,
            ]);
            $this->audit(
                $request,
                $locked,
                $isScheduled ? 'announcement.scheduled' : 'announcement.published',
                [
                    'reason' => trim($validated['reason']),
                    'scheduled_for' => $scheduledFor?->toIso8601String(),
                ],
            );
        });

        $announcement->refresh();
        if ($announcement->status === 'published') {
            $publisher->notifyAnnouncement($announcement);
            $announcement->update(['notifications_sent_at' => now()]);
        }

        return redirect()->route('admin.announcements.index')
            ->with('status', $announcement->status === 'scheduled' ? 'announcement-scheduled' : 'announcement-published');
    }

    public function unpublish(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $announcement, $validated): void {
            $locked = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            abort_unless(in_array($locked->status, ['published', 'scheduled'], true), 422, 'Only published or scheduled notices can be withdrawn.');
            $locked->update([
                'status' => 'unpublished',
                'is_public' => false,
                'scheduled_for' => null,
            ]);
            $this->audit($request, $locked, 'announcement.unpublished', ['reason' => trim($validated['reason'])]);
        });

        return redirect()->route('admin.announcements.index')->with('status', 'announcement-unpublished');
    }

    public function archive(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $announcement, $validated): void {
            $locked = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
            abort_unless($locked->status !== 'archived', 422, 'This notice is already archived.');
            $locked->update([
                'status' => 'archived',
                'is_public' => false,
                'scheduled_for' => null,
                'archived_at' => now(),
            ]);
            $this->audit($request, $locked, 'announcement.archived', ['reason' => trim($validated['reason'])]);
        });

        return redirect()->route('admin.announcements.index')->with('status', 'announcement-archived');
    }

    private function audit(Request $request, Announcement $announcement, string $event, array $metadata): void
    {
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'event' => $event,
            'auditable_type' => Announcement::class,
            'auditable_id' => $announcement->id,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'occurred_at' => now(),
        ]);
    }
}
