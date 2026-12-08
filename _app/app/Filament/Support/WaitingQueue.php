<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A resource whose list holds work waiting for staff: the one query behind its menu badge and its dashboard card, so the count
 * and the age of the oldest record never describe different sets.
 */
interface WaitingQueue
{
    /**
     * @return Builder<Model>
     */
    public static function waitingQuery(): Builder;
}
