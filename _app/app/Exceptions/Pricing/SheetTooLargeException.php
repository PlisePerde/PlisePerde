<?php

declare(strict_types=1);

namespace App\Exceptions\Pricing;

use RuntimeException;

/**
 * A spreadsheet has more rows than one import takes (`pricing.import_max_rows`); the file itself is readable, so the person is told the real reason.
 */
final class SheetTooLargeException extends RuntimeException {}
