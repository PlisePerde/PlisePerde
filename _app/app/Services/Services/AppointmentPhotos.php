<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Exceptions\Services\AppointmentException;
use App\Models\Appointment;
use App\Services\Security\ImageReencoder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Photos of a visit: the request's own picture (HZM-27) and the before/after pictures (HZM-38). Every photo is re-encoded, so GPS and other EXIF data never reach the disk (HZM-45),
 * stored privately under a random name, and counted once by content: sending the same file twice (a retry on a weak
 * connection, HZM-44) adds nothing.
 */
final readonly class AppointmentPhotos
{
    /** The customer's own picture with the request (HZM-27) and the team's before and after pictures (HZM-38). */
    private const array PHASES = ['request', 'before', 'after'];

    public function __construct(private ImageReencoder $images) {}

    /**
     * @param  string  $contents  the raw bytes of the uploaded file
     *
     * @throws AppointmentException
     */
    public function add(Appointment $appointment, string $phase, string $contents, ?int $userId): bool
    {
        if (! in_array($phase, self::PHASES, true)) {
            throw AppointmentException::imageInvalid();
        }

        try {
            $clean = $this->images->toWebp($contents);
        } catch (InvalidArgumentException) {
            throw AppointmentException::imageInvalid();
        }

        $hash = hash('sha256', $clean);

        if (DB::table('appointment_photos')->where('appointment_id', $appointment->id)->where('sha256', $hash)->exists()) {
            return false;
        }

        $path = 'appointments/'.$appointment->public_id.'/'.Str::uuid().'.webp';
        Storage::disk('local')->put($path, $clean);

        DB::table('appointment_photos')->insert(['appointment_id' => $appointment->id, 'phase' => $phase, 'path' => $path, 'sha256' => $hash, 'size_kb' => (int) ceil(strlen($clean) / 1024), 'uploaded_by_user_id' => $userId, 'created_at' => now()]);

        return true;
    }

    public function count(Appointment $appointment, string $phase): int
    {
        return DB::table('appointment_photos')->where('appointment_id', $appointment->id)->where('phase', $phase)->count();
    }
}
