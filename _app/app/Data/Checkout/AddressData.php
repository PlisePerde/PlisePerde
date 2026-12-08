<?php

declare(strict_types=1);

namespace App\Data\Checkout;

/**
 * A postal address typed at checkout; the order stores its names as text so later reference changes do not alter it.
 */
final readonly class AddressData
{
    public function __construct(
        public string $countryCode,
        public string $provinceName,
        public string $districtName,
        public string $addressLine1,
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?string $companyName = null,
        public ?string $taxOffice = null,
        public ?string $taxNumber = null,
        public ?string $neighbourhoodName = null,
        public ?string $addressLine2 = null,
        public ?string $postalCode = null,
        public ?string $directions = null,
        public ?string $phone = null,
        public ?string $nationalId = null,
    ) {}

    /**
     * The same address carrying the T.C. identity number the member saved with it (Q-125); it is stored encrypted on the invoice address only.
     */
    public function withNationalId(?string $nationalId): self
    {
        return new self(
            $this->countryCode, $this->provinceName, $this->districtName, $this->addressLine1, $this->firstName, $this->lastName, $this->companyName, $this->taxOffice,
            $this->taxNumber, $this->neighbourhoodName, $this->addressLine2, $this->postalCode, $this->directions, $this->phone, $nationalId,
        );
    }

    public function isCorporate(): bool
    {
        return $this->companyName !== null && $this->taxNumber !== null;
    }
}
