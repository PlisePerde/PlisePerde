<?php

declare(strict_types=1);

namespace App\Exceptions\Invoicing;

use RuntimeException;

/**
 * The integrator cannot answer right now (rate limit, a check that is temporarily unavailable, a job still running).
 * Not a fault of the document: it waits and is tried again, and nobody is alerted.
 */
final class IntegratorBusyException extends RuntimeException {}
