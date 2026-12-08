<?php

declare(strict_types=1);

return [
    // Waits in milliseconds before a whole business transaction runs again after a deadlock or a lock wait timeout (database
    // contract, "MySQL deadlock ve timeout"): the number of waits is the retry limit.
    'retry_delays_ms' => [50, 200],
];
