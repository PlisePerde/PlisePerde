<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/** The store app a phone runs (ADR-0799). */
enum AppPlatform: string
{
    use ListsValues;

    case Ios = 'ios';
    case Android = 'android';
}
