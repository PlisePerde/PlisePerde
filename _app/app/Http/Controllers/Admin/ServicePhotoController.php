<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Service\ServicePhotoShelf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * `/{admin}/service-photo/{publicId}/?n=…`: one file of a service request shown in the page, behind the admin panel's
 * authentication and a short signature. The permission is checked again and every view is written to the audit log.
 */
final readonly class ServicePhotoController
{
    public function __construct(private ServicePhotoShelf $shelf, private AuditLogger $audit) {}

    public function __invoke(Request $request, string $publicId): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $record = ServiceRequest::findByPublicId($publicId);
        abort_if(! $record instanceof ServiceRequest, 404);
        $viewer = $request->user();
        abort_unless($viewer instanceof User && $this->shelf->mayView($viewer, $record), 403);
        $file = $this->shelf->files($record)[$request->integer('n')] ?? null;
        abort_if($file === null || ! Storage::disk('local')->exists($file['path']), 404);
        $this->audit->record('documents', 'viewed', 'Service request file viewed', ['document' => 'service_file', 'request' => $record->public_id], $record, $viewer);

        return Storage::disk('local')->response($file['path'], basename($file['path']), ['Content-Type' => $file['mime_type'], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], 'inline');
    }
}
