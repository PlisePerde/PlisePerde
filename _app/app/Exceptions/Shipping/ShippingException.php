<?php

declare(strict_types=1);

namespace App\Exceptions\Shipping;

use RuntimeException;

final class ShippingException extends RuntimeException
{
    public static function missingPackageData(int $productId): self
    {
        return new self('Product '.$productId.' has no packaging data or package allowance, so no package can be built.');
    }

    public static function unsupportedLine(int $productId): self
    {
        return new self('Product '.$productId.' has no shipping package model yet.');
    }
}
