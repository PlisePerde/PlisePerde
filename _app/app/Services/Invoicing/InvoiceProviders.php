<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Settings\IntegrationSettings;

/**
 * Resolves the integrator named in `integrations.e_invoice_driver` from `config/invoicing.php` (DOK-28). No driver means
 * invoices are cut by hand (Q-94 interim); an unknown name, and the fake driver in production, are treated the same way,
 * never guessed.
 */
final readonly class InvoiceProviders
{
    public function __construct(private IntegrationSettings $integrations) {}

    public function current(): ?EInvoiceProvider
    {
        $name = $this->integrations->e_invoice_driver;

        if ($name === null || ! in_array($name, $this->names(), true)) {
            return null;
        }

        $driver = app((string) config('invoicing.drivers.'.$name));

        return $driver instanceof EInvoiceProvider ? $driver : null;
    }

    /**
     * Why a registered driver cannot be chosen (its API documentation could not be verified), as a translation key under
     * `e_invoice.unavailable`; null for a usable driver.
     */
    public function unavailableReason(string $name): ?string
    {
        $reason = config('invoicing.unavailable.'.$name);

        return is_string($reason) ? $reason : null;
    }

    /**
     * Drivers the panel may store.
     *
     * @return list<string>
     */
    public function selectable(): array
    {
        return array_values(array_filter($this->names(), fn (string $name): bool => $this->unavailableReason($name) === null));
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_values(array_filter(
            array_map(strval(...), array_keys(config()->array('invoicing.drivers'))),
            static fn (string $name): bool => $name !== config('invoicing.fake_driver') || ! app()->isProduction(),
        ));
    }
}
