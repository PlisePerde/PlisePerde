<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Where the screens a message to a member leads to live. The panel supplies the addresses, so services stay independent of it.
 */
interface CustomerLinks
{
    /**
     * Without a language the main language's page.
     */
    public function orders(?string $locale = null): string;

    public function security(?string $locale = null): string;
}
