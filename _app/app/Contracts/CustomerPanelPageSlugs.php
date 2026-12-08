<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * The first path segment of every page the customer panel registers, so a service can list them without knowing the panel library.
 */
interface CustomerPanelPageSlugs
{
    /**
     * @return list<string>
     */
    public function firstSegments(): array;
}
