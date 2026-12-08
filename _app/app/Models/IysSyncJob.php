<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One report of a consent event to or from the İYS (`iys_sync_jobs`); written by the sync services only.
 *
 * @property int $id
 * @property int $consent_id
 * @property string $direction
 * @property string $status
 * @property int $attempts
 * @property string|null $last_error_code
 * @property Carbon|null $completed_at
 */
#[Fillable([])]
final class IysSyncJob extends Model
{
    #[\Override]
    protected $table = 'iys_sync_jobs';

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
