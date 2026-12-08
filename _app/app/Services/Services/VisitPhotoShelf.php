<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Models\Appointment;
use App\Models\AppointmentPhoto;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * The pictures of one visit for the team working on it. Who may see them is whoever may see the visit's personal data, which
 * for an installer means only the visits of the own team; every address is signed and short-lived.
 */
final readonly class VisitPhotoShelf
{
    public const string ROUTE = 'filament.admin.visits.photo';

    public function __construct(private AuditLogger $audit) {}

    public function mayView(?User $actor, Appointment $visit): bool
    {
        return $actor instanceof User && $actor->can('viewPersonalData', $visit);
    }

    /**
     * @return list<array{url: string, label: string}>
     */
    public function addresses(?User $actor, Appointment $visit): array
    {
        if (! $this->mayView($actor, $visit)) {
            return [];
        }

        $until = now()->addMinutes(config()->integer('panel_limits.service.photo_url_minutes'));

        return array_values($visit->photos()->orderBy('id')->get()->map(static fn (AppointmentPhoto $photo): array => [
            'url' => URL::temporarySignedRoute(self::ROUTE, $until, ['publicId' => $visit->public_id, 'n' => $photo->id]),
            'label' => (string) __('admin.task.'.($photo->phase === 'request' ? 'photos' : $photo->phase)),
        ])->all());
    }

    /**
     * Removes a picture the team sent by mistake: the row and the file, with a trace.
     */
    public function remove(Appointment $visit, int $photoId, User $actor): bool
    {
        $photo = $visit->photos()->whereKey($photoId)->whereIn('phase', ['before', 'after'])->first();

        if (! $photo instanceof AppointmentPhoto) {
            return false;
        }

        DB::transaction(function () use ($visit, $photo, $actor): void {
            $photo->delete();
            $this->audit->record('appointments', 'photo_removed', 'Visit photo removed by the team', ['appointment' => $visit->public_id, 'phase' => $photo->phase], $visit, $actor);
        });
        Storage::disk('local')->delete((string) $photo->path);

        return true;
    }
}
