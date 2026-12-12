<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Production capacity lines (docs/03-domain/production.md, ADR-0120)
|--------------------------------------------------------------------------
| `production_capacities.capacity_key` names a line of the workshop. The shop makes one product family today, so one line
| carries every made-to-measure order; a second line is added here and gets its own capacity rows, and the scheduler is asked
| for it by key.
*/

return [
    'capacity_keys' => ['pleated'],

    'default_capacity_key' => 'pleated',

    // How many days from today the production plan screen shows.
    'schedule_days' => 14,

    // The hand-over line of the product page: the share of a day's capacity from which the workshop counts as busy, and how long a
    // cached page may keep the line before the production plan is read again.
    'dispatch_notice' => ['busy_percent' => 80, 'cache_seconds' => 900],
];
