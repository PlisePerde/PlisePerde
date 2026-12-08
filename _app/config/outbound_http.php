<?php

declare(strict_types=1);

/*
| Outbound HTTP calls (ENT-20). Every driver sets its own answer timeout; the time to open a connection is the same for all
| of them, so a dead host never holds a request or a worker for the whole answer time.
*/
return [
    'connect_timeout_seconds' => 10,
];
