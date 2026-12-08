<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An evidence photo taken during an appointment (before/after the work); the file lives on the private disk.
 *
 * @property int $id
 * @property int $appointment_id
 * @property string $phase
 * @property string $path
 * @property string $sha256
 * @property int $size_kb
 * @property Carbon $created_at
 */
#[Fillable(['appointment_id', 'phase', 'path', 'sha256', 'size_kb', 'uploaded_by_user_id', 'created_at'])]
final class AppointmentPhoto extends Model
{
    public const null UPDATED_AT = null;

    #[\Override]
    protected $table = 'appointment_photos';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
