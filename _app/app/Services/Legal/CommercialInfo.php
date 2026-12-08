<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Services\Customers\TaxNumberCheck;
use App\Services\Localization\TurkishText;
use App\Settings\ContactSettings;
use App\Settings\LegalSettings;

/**
 * The seller's commercial details (TCB-01…TCB-05): which of the required ones are still empty or wrongly written, and the format
 * checks the settings form uses. The shop takes orders in production only while every required detail is filled and valid.
 */
final readonly class CommercialInfo
{
    public const int TAX_NUMBER_COMPANY = 10;

    public const int TAX_NUMBER_PERSON = 11;

    public const int MERSIS_LENGTH = 16;

    private const string KEP_DOMAIN_SUFFIX = '.kep.tr';

    public function __construct(private LegalSettings $legal, private ContactSettings $contact, private TurkishText $text) {}

    /**
     * Setting keys (`legal.*`, `contact.*`) of the required details that are empty or invalid; empty when all is well.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];
        $required = [
            'legal.company_title' => $this->legal->company_title,
            'legal.tax_office' => $this->legal->tax_office,
            'legal.tax_number' => $this->legal->tax_number,
            'legal.mersis_number' => $this->legal->mersis_number,
            'legal.etbis_code' => $this->legal->etbis_code,
            'legal.kep_address' => $this->legal->kep_address,
            'contact.address_street' => $this->contact->address_street,
            'contact.address_district' => $this->contact->address_district,
            'contact.address_city' => $this->contact->address_city,
            'contact.phone_e164' => $this->contact->phone_e164,
            'contact.email' => $this->contact->email,
        ];

        foreach ($required as $key => $value) {
            // On a live shop a stand-in value counts as missing, so a forgotten one never reaches a customer's contract.
            if (trim((string) $value) === '' || (app()->isProduction() && app(DemoCompanyInfo::class)->isStandIn($key, (string) $value))) {
                $problems[] = $key;
            }
        }

        foreach (['legal.tax_number' => $this->validTaxNumber(...), 'legal.mersis_number' => $this->validMersis(...), 'legal.kep_address' => $this->validKep(...)] as $key => $check) {
            if (! in_array($key, $problems, true) && ! $check((string) $this->legal->{substr($key, 6)})) {
                $problems[] = $key;
            }
        }

        return $problems;
    }

    public function isComplete(): bool
    {
        return $this->problems() === [];
    }

    /**
     * 10 digits for a company, 11 for a sole trader's national ID number (TCB-05), and the check digits must match: the number is
     * printed on every invoice and contract, so a mistyped one must not pass (S-LEG seller check, same rule as the buyer's C-001).
     */
    public function validTaxNumber(string $value): bool
    {
        return preg_match('/^\d{'.self::TAX_NUMBER_COMPANY.'}$|^\d{'.self::TAX_NUMBER_PERSON.'}$/', $value) === 1
            && TaxNumberCheck::of($value) === TaxNumberCheck::VALID;
    }

    public function validMersis(string $value): bool
    {
        return preg_match('/^\d{'.self::MERSIS_LENGTH.'}$/', $value) === 1;
    }

    /**
     * An e-mail address in a registered-electronic-mail domain (`….kep.tr`).
     */
    public function validKep(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false && str_ends_with($this->text->lower($value, 'en'), self::KEP_DOMAIN_SUFFIX);
    }
}
