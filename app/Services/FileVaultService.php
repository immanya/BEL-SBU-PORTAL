<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileVaultService
{
    /**
     * Validates extension & size, hashes file with SHA-256, and stores it
     * strictly outside public/ under storage/app/private/bel_vault/.
     */
    public function store(UploadedFile $file, Model $attachable, User $uploader): Attachment
    {
        $allowed = config('bel.uploads.allowed_extensions', []);
        $maxKb = (int) config('bel.uploads.max_size_kb', 10240);
        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, $allowed, true)) {
            throw new InvalidArgumentException("File type .{$ext} is not permitted by intranet upload policy.");
        }
        if (($file->getSize() / 1024) > $maxKb) {
            throw new InvalidArgumentException("File exceeds maximum allowed size of {$maxKb} KB.");
        }

        $safeName = Str::uuid()->toString() . '.' . $ext;
        $folder = 'bel_vault/' . now()->format('Y/m');
        $storedPath = $file->storeAs($folder, $safeName, config('bel.uploads.disk', 'local'));
        $sha256 = hash_file('sha256', $file->getRealPath());

        return Attachment::create([
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'uploaded_by' => $uploader->id,
            'original_name' => basename($file->getClientOriginalName()),
            'stored_path' => $storedPath,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize(),
            'sha256_hash' => $sha256,
        ]);
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        $disk = config('bel.uploads.disk', 'local');
        abort_unless(Storage::disk($disk)->exists($attachment->stored_path), 404, 'File missing from vault.');

        return Storage::disk($disk)->download($attachment->stored_path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
