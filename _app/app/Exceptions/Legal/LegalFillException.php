<?php

declare(strict_types=1);

namespace App\Exceptions\Legal;

use RuntimeException;

final class LegalFillException extends RuntimeException
{
    /**
     * @param  list<string>  $placeholders
     */
    public static function missing(array $placeholders): self
    {
        return new self('A legal text cannot be filled, these required details are empty: '.implode(', ', $placeholders));
    }
}
