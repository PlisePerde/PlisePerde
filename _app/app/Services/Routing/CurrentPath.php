<?php

declare(strict_types=1);

namespace App\Services\Routing;

/**
 * The address of the running request in the form menu links use: leading and trailing slash, and a single "/" for the root.
 */
final class CurrentPath
{
    public static function get(): string
    {
        return rtrim('/'.trim(request()->path(), '/'), '/').'/';
    }
}
