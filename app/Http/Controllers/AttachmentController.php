<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\FileVaultService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(private readonly FileVaultService $vault) {}

    public function download(Attachment $attachment): StreamedResponse
    {
        Gate::authorize('download', $attachment);

        return $this->vault->download($attachment);
    }
}
