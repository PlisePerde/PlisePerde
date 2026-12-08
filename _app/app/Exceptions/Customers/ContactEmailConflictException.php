<?php

declare(strict_types=1);

namespace App\Exceptions\Customers;

use RuntimeException;

/**
 * The database treats the address as the same as another account's address (MySQL compares `users.email` without case and accent),
 * although the canonical keys differ. Opening a second account would make sign-in by address ambiguous, so nothing is created.
 */
final class ContactEmailConflictException extends RuntimeException {}
