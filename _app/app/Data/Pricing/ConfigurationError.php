<?php

declare(strict_types=1);

namespace App\Data\Pricing;

use App\Enums\ConfigurationErrorCode;

final readonly class ConfigurationError
{
    /**
     * @param  array<string, int|string>  $parameters  values for the translation message
     */
    public function __construct(public ConfigurationErrorCode $code, public array $parameters = []) {}
}
