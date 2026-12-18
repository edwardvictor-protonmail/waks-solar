<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class ScheduledAnnouncementPublisher
{
    public function __construct(private readonly ShareholderAudienceNotifier $audiences) {}

    public function publishDue(): int
    {
        $published = 0;

        Announcement::query()
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', now())
            ->orderBy('id')
            ->chunkById(50, function ($announcements) use (&$published): void {
                foreach ($announcements as $announcement) {
                    $ready = DB::transaction(function () use ($announcement): ?Announcement {
                        $locked = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);

                        if ($locked->status !== 'scheduled'
                            || $locked->scheduled_for === null
                            || $locked->scheduled_for->isFuture()) {
                            return null;
                        }

                        if ($locked->department_id !== null
                            && ! $locked->department()->where('status', 'active')->exists()) {
                            $locked->update([
                                'status' => 'unpublished',
                                'is_public' => false,
                                'scheduled_for' => null,
                            ]);
                            AuditLog::create([
                                'event' => 'announcement.scheduled_cancelled',
                                'auditable_type' => Announcement::class,
                                'auditable_id' => $locked->id,
                                'metadata' => ['reason' => 'department_not_active'],
                                'occurred_at' => now(),
                            ]);

                            return null;
                        }

                        $locked->update([
                            'status' => 'published',
                            'is_public' => true,
                            'published_at' => now(),
                        ]);
                        AuditLog::create([
                            'event' => 'announcement.scheduled_published',
                            'auditable_type' => Announcement::class,
                            'auditable_id' => $locked->id,
                            'metadata' => ['scheduled_for' => $locked->scheduled_for->toIso8601String()],
                            'occurred_at' => now(),
                        ]);

                        return $locked->fresh();
                    });

                    if ($ready === null) {
                        continue;
                    }

                    $this->notifyAnnouncement($ready);
                    $ready->update(['notifications_sent_at' => now()]);
                    $published++;
                }
            });

        return $published;
    }

    public function notifyAnnouncement(Announcement $announcement): void
    {
        $action = ['type' => 'announcement', 'id' => $announcement->id];
        $message = 'An official WAKS SOLAR notice has been published.';

        if ($announcement->department_id === null) {
            $this->audiences->notifyCompanyShareholders($announcement->title, $message, $action);

            return;
        }

        $this->audiences->notifyDepartment($announcement->department_id, $announcement->title, $message, $action);
    }
}
