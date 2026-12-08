<?php

declare(strict_types=1);

namespace App\Data\Invoicing;

/**
 * Who the document is cut to, copied from the order's billing address and contact at the moment of the request.
 */
final readonly class InvoiceBuyer
{
    public function __construct(
        public string $name,
        public bool $isCompany,
        public ?string $taxNumber,
        public ?string $taxOffice,
        public ?string $email,
        public ?string $phone,
        public string $address,
        public ?string $district,
        public ?string $city,
        public ?string $postalCode,
        public string $countryCode,
    ) {}

    /**
     * Whether the tax number identifies the buyer: the placeholder an e-archive document carries for a person who gave no identity number does not (Q-125).
     */
    public function isIdentified(): bool
    {
        return $this->taxNumber !== null && $this->taxNumber !== config()->string('invoicing.individual_placeholder_tax_number');
    }
}
