<?php

declare(strict_types=1);

namespace App\Exceptions\Messaging;

use RuntimeException;

/**
 * A delivery failure no retry can fix, such as an invalid number or a block-listed address (OTM-16).
 */
final class PermanentDeliveryException extends RuntimeException {}
