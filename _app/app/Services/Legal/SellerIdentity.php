<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Settings\ContactSettings;
use App\Settings\LegalSettings;

/**
 * The seller's identity as labelled lines, from the contact and legal settings (TCB-01, TCB-06, TCB-07): the same block closes
 * the footer's commercial strip, the order summary and quote PDFs and every e-mail. Empty details are left out, nothing is typed.
 */
final readonly class SellerIdentity
{
    public function __construct(private LegalSettings $legal, private ContactSettings $contact) {}

    public function address(): string
    {
        return implode(', ', array_filter([
            trim($this->contact->address_street.' '.$this->contact->address_neighbourhood),
            trim($this->contact->address_postal_code.' '.$this->contact->address_district),
            $this->contact->address_city,
        ]));
    }

    /**
     * Registration details that are not printed next to the brand: label => value.
     *
     * @return array<string, string>
     */
    public function registrations(string $locale): array
    {
        return $this->filled([
            'address' => $this->address(),
            'mersis' => $this->legal->mersis_number,
            'trade_registry' => $this->legal->trade_registry_number,
            'chamber' => $this->legal->chamber_name[$locale] ?? null,
            'kep' => $this->legal->kep_address,
        ], $locale);
    }

    /**
     * The complete block for a document or an e-mail footer.
     *
     * @return array<string, string> label => value
     */
    public function lines(string $locale): array
    {
        return $this->filled([
            'title' => $this->legal->company_title,
            'address' => $this->address(),
            'phone' => $this->contact->phone_display !== '' ? $this->contact->phone_display : $this->contact->phone_e164,
            'email' => $this->contact->email,
            'tax_office' => $this->legal->tax_office,
            'tax_number' => $this->legal->tax_number,
            'mersis' => $this->legal->mersis_number,
            'trade_registry' => $this->legal->trade_registry_number,
            'chamber' => $this->legal->chamber_name[$locale] ?? null,
            'kep' => $this->legal->kep_address,
        ], $locale);
    }

    /**
     * @param  array<string, string|null>  $values  label key in lang/{locale}/seller.php => value
     * @return array<string, string>
     */
    private function filled(array $values, string $locale): array
    {
        $lines = [];

        foreach ($values as $key => $value) {
            if ($value !== null && trim($value) !== '') {
                $lines[(string) __('seller.'.$key, [], $locale)] = $value;
            }
        }

        return $lines;
    }
}
