<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\FinancialReportPublication;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportDownloadController extends Controller
{
    public function __invoke(Department $department, FinancialReportPublication $report): StreamedResponse
    {
        abort_unless(
            $department->is_published
                && (int) $report->department_id === (int) $department->getKey()
                && $report->status === 'published'
                && $report->approved_at !== null
                && $report->approved_at->lte(now())
                && $report->published_at !== null
                && $report->published_at->lte(now()),
            404,
        );
        abort_unless(Storage::disk($report->storage_disk)->exists($report->storage_path), 404);

        return Storage::disk($report->storage_disk)->download(
            $report->storage_path,
            basename($report->storage_path),
        );
    }
}
