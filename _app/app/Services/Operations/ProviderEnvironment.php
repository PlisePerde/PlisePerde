<?php

declare(strict_types=1);

namespace App\Services\Operations;

/**
 * Which provider environments this installation may talk to. Tests that script a production host replace it, so they
 * do not have to pretend that the whole application runs in production.
 */
final readonly class ProviderEnvironment
{
    /** @param  bool|null  $live  stated by a test that fakes a provider's production host; null asks the environment */
    public function __construct(private ?bool $live = null) {}

    public function allowsLive(): bool
    {
        return $this->live ?? app()->isProduction();
    }
}
