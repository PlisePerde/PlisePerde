<?php

declare(strict_types=1);

namespace App\Exceptions\Production;

use RuntimeException;

/**
 * A row already starts on or after the chosen day; opening a week there would leave two templates in force.
 */
final class CapacityWeekException extends RuntimeException {}
