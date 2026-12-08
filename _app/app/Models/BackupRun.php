<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * One backup run at one destination, as BackupRunLog writes it; the panel only reads it.
 *
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $restore_tested_at
 */
final class BackupRun extends Model
{
    #[\Override]
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime', 'restore_tested_at' => 'immutable_datetime', 'size_bytes' => 'integer'];
    }
}
