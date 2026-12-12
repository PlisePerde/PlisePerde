<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/** Apple keeps test (sandbox) and live phones on separate servers; a token only works on its own. */
enum AppPushEnvironment: string
{
    use ListsValues;

    case Production = 'production';
    case Sandbox = 'sandbox';
}
