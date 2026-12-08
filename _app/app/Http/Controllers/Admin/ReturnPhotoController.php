<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Returns\ReturnPhotoShelf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * `/{admin}/return-photo/{publicId}/?n=…`: one evidence photo shown in the page, behind the admin panel's authentication and a
 * short signature. The permission is checked again here and every view is written to the audit log.
 */
final readonly class ReturnPhotoController
{
    public function __construct(private ReturnPhotoShelf $shelf, private AuditLogger $audit) {}

    public function __invoke(Request $request, string $publicId): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $return = ReturnRequest::findByPublicId($publicId);
        abort_if(! $return instanceof ReturnRequest, 404);
        $viewer = $request->user();
        abort_unless($viewer instanceof User && $this->shelf->mayView($viewer, $return), 403);
        $path = $this->shelf->paths($return)[$request->integer('n')] ?? null;
        abort_if($path === null, 404);
        $this->audit->record('return', 'return_photo_viewed', 'Return photo viewed', ['return' => $return->public_id], $return, $viewer);

        return Storage::disk('local')->response($path, basename($path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], 'inline');
    }
}
