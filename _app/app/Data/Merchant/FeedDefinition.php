<?php

declare(strict_types=1);

namespace App\Data\Merchant;

/**
 * One country feed taken from config/merchant.php.
 */
final readonly class FeedDefinition
{
    public function __construct(public string $key, public string $country, public string $locale, public string $currency, public string $zoneKey) {}
}
