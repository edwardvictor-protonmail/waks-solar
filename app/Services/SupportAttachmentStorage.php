<?php

namespace App\Services;

use App\Models\SupportMessage;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;

class SupportAttachmentStorage
{
    public function attach(SupportMessage $message, array $files): array
    {
        $paths = [];

        try {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $path = $file->store('support/'.$message->ticket->reference, 'private');
                if (! is_string($path)) {
                    throw new RuntimeException('A support attachment could not be stored securely.');
                }

                $paths[] = $path;
                $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                $message->attachments()->create([
                    'storage_disk' => 'private',
                    'storage_path' => $path,
                    'original_name' => mb_substr($originalName, 0, 255),
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                ]);
            }
        } catch (Throwable $exception) {
            \Illuminate\Support\Facades\Storage::disk('private')->delete($paths);

            throw $exception;
        }

        return $paths;
    }
}
