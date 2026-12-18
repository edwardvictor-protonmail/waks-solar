<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->publiclyPublished()
            ->where(function ($query): void {
                $query->whereNull('department_id')
                    ->orWhereHas('department', fn ($department) => $department->where('is_published', true)->where('status', 'active'));
            })
            ->with('department:id,name,slug')
            ->latest('published_at')
            ->paginate(12);

        return view('pages.announcements', compact('announcements'));
    }
}
