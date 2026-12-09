<?php

namespace App\Http\Controllers;

use App\Models\IssueAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function show(Request $request, IssueAttachment $attachment): StreamedResponse
    {
        abort_unless($request->user()?->is_active, 403, 'Your account is inactive.');

        $attachment->loadMissing('issue');

        Gate::authorize('view', $attachment);

        abort_unless(
            Storage::disk($attachment->disk)->exists($attachment->file_path),
            404,
            'Attachment file not found.'
        );

        return Storage::disk($attachment->disk)->response(
            $attachment->file_path,
            $attachment->original_name,
            [
                'Content-Type' => $attachment->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
            ]
        );
    }
}
