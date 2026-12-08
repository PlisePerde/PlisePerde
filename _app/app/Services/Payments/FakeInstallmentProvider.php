<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\InstallmentProvider;
use App\Data\Payments\InstallmentOption;

/**
 * In-memory instalment table for local work and tests (TDA-07): the figures are whatever the test sets, never calculated here.
 */
final class FakeInstallmentProvider implements InstallmentProvider
{
    /** @var list<InstallmentOption> */
    public array $table = [];

    public int $calls = 0;

    public function options(int $amountMinor, string $currencyCode, ?string $bin = null): array
    {
        $this->calls++;

        return $this->table;
    }
}
