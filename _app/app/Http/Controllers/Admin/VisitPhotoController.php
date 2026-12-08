<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Appointment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Services\VisitPhotoShelf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * `/{admin}/visit-photo/{publicId}/?n=…`: one picture of a visit shown in the page, behind the admin panel's authentication
 * and a short signature. The permission is checked again and every view is written to the audit log.
 */
final readonly class VisitPhotoController
{
    public function __construct(private VisitPhotoShelf $shelf, private AuditLogger $audit) {}

    public function __invoke(Request $request, string $publicId): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $visit = Appointment::findByPublicId($publicId);
        abort_if(! $visit instanceof Appointment, 404);
        $viewer = $request->user();
        abort_unless($viewer instanceof User && $this->shelf->mayView($viewer, $visit), 403);
        $photo = $visit->photos()->whereKey($request->integer('n'))->first();
        abort_if($photo === null || ! Storage::disk('local')->exists((string) $photo->path), 404);
        $this->audit->record('appointments', 'photo_viewed', 'Visit photo viewed', ['appointment' => $visit->public_id], $visit, $viewer);

        return Storage::disk('local')->response((string) $photo->path, basename((string) $photo->path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], 'inline');
    }
}
