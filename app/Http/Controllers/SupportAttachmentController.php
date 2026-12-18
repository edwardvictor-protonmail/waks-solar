<?php

namespace App\Http\Controllers;

use App\Models\SupportAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupportAttachmentController extends Controller
{
    public function __invoke(Request $request, SupportAttachment $attachment): StreamedResponse
    {
        $message = $attachment->message()->with('ticket')->firstOrFail();
        $ticket = $message->ticket;
        $isOwner = (int) $ticket->user_id === (int) $request->user()->id;
        $isSupportAdministrator = $request->user()->hasPermission('support-tickets.manage');
        abort_unless(($isOwner && ! $message->is_internal) || $isSupportAdministrator, 404);
        abort_unless(Storage::disk($attachment->storage_disk)->exists($attachment->storage_path), 404);

        return Storage::disk($attachment->storage_disk)->download(
            $attachment->storage_path,
            $attachment->original_name ?? basename($attachment->storage_path),
        );
    }
}
