<?php

declare(strict_types=1);

namespace App\Exceptions\Cart;

use RuntimeException;

/**
 * The cart root changed while a write was running: the version the write read is no longer the stored one (SPT-03).
 */
final class CartVersionConflictException extends RuntimeException {}
