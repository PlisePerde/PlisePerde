<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Slug;

/**
 * The admin path rule (URL-64, routing.md §6.1, ADR-0787): letters, digits and single hyphens, never a reserved name or a
 * language code, and never an address the slug table already holds. The panel answers only to the exact letter case it is set to
 * ("FENETRE"); the same word in lower case is an ordinary missing page, and a reserved name is refused in either case. The current path and the default one (reset) are always
 * acceptable. A minimum length is still open (Q-117).
 */
final readonly class AdminPathValidator
{
    private const string FORMAT = '/^[A-Za-z0-9]+(-[A-Za-z0-9]+)*$/';

    public function __construct(private AdminPath $adminPath, private ReservedNames $reserved) {}

    public function isValid(string $path): bool
    {
        if (preg_match(self::FORMAT, $path) !== 1) {
            return false;
        }

        if ($path === $this->adminPath->current() || $path === $this->adminPath->default()) {
            return true;
        }

        return ! $this->reserved->isReserved(TrailingSlashPolicy::lowercase($path)) && Slug::query()->where('slug', $path)->doesntExist();
    }
}
