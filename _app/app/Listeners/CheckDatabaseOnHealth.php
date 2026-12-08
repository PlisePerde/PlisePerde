<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;

/**
 * `/up` must fail when the database is unreachable (monitoring.md, MON-03): the query throws and the framework answers 500.
 * The response carries no detail.
 */
final class CheckDatabaseOnHealth
{
    public function handle(DiagnosingHealth $event): void
    {
        DB::select('select 1');
    }
}
