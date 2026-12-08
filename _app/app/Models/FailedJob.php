<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A job the queue gave up on (the framework's `failed_jobs` table). Read-only: retrying and removing go through the
 * queue's own commands.
 *
 * @property int $id
 * @property string $uuid
 * @property string $queue
 * @property string $payload
 * @property string $exception
 * @property Carbon $failed_at
 */
#[Fillable([])]
final class FailedJob extends Model
{
    #[\Override]
    protected $table = 'failed_jobs';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['failed_at' => 'datetime'];
    }
}
