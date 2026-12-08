<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Settings\RetentionSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes the before/after photos of a visit once `retention.installation_photo_retention_months` have passed since the upload
 * (HZM-38, RET-03): the file leaves the private disk and the row goes with it; the visit, its checklist and the delivery
 * confirmation stay. With the setting empty nothing is purged: the period is the counsel's decision (Q-14).
 */
final readonly class InstallationPhotoPurger
{
    public function __construct(private RetentionSettings $retention) {}

    /**
     * @return int photos deleted
     */
    public function purge(): int
    {
        $months = $this->retention->installation_photo_retention_months;

        if ($months === null || $months < 1) {
            return 0;
        }

        $cutoff = now()->subMonths($months)->toDateTimeString();
        $deleted = 0;

        $batch = config()->integer('ops.prune.batch_size');

        do {
            $photos = DB::table('appointment_photos')->where('created_at', '<', $cutoff)->orderBy('id')->limit($batch)->get(['id', 'path']);

            foreach ($photos as $photo) {
                Storage::disk('local')->delete((string) $photo->path);
                DB::table('appointment_photos')->where('id', $photo->id)->delete();
                $deleted++;
            }
        } while ($photos->count() === $batch);

        return $deleted;
    }
}
