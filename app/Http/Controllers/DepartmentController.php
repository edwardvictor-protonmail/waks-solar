<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ShareholderLevel;
use App\Services\PublicDepartmentOfferingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'active', 'suspended'])],
        ]);

        $departments = Department::query()
            ->where('status', '!=', 'archived')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $term = '%'.$search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere(function (Builder $query) use ($term): void {
                            $query->where('is_published', true)
                                ->where('description', 'like', $term);
                        });
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->orderBy('name')
            ->get();

        return view('pages.departments.index', compact('departments', 'filters'));
    }

    public function show(Department $department, PublicDepartmentOfferingService $publicOfferings): View
    {
        abort_if($department->status === 'archived', 404);
        $isPublished = $department->is_published;
        $offerings = $publicOfferings->forDepartment($department);
        $shareholderLevels = ShareholderLevel::query()->orderBy('amount_kobo')->get();
        $canStartApplication = $department->status === 'active' && $isPublished;
        $reports = $isPublished
            ? $department->reports()
                ->publiclyPublished()
                ->orderByDesc('period_end')
                ->get()
            : collect();
        $announcements = $isPublished
            ? $department->announcements()
                ->publiclyPublished()
                ->where('category', 'announcement')
                ->orderByDesc('published_at')
                ->get()
            : collect();
        $developmentUpdates = $isPublished
            ? $department->developmentUpdates()
                ->publiclyPublished()
                ->orderByDesc('published_at')
                ->get()
            : collect();
        $fundingTargetKobo = $isPublished ? $department->funding_target_kobo : null;

        return view('pages.departments.show', compact(
            'department',
            'offerings',
            'shareholderLevels',
            'canStartApplication',
            'reports',
            'announcements',
            'developmentUpdates',
            'fundingTargetKobo',
        ));
    }
}
