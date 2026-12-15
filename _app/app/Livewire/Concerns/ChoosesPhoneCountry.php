<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Identity\PhoneCountries;
use App\Services\Identity\PhoneDefaultCountry;
use App\Services\Identity\PhoneNormalizer;

/**
 * The flag country picker of a storefront phone field (MUS-36, T-2.5.06): the chosen country reads a number written without a
 * country code, a leading `+` or `00` always wins (MUS-34). The country starts at the visitor's region, else the site's default
 * phone country; a value the browser sends that is not a known country is ignored.
 */
trait ChoosesPhoneCountry
{
    public string $phoneCountry = '';

    public function mountChoosesPhoneCountry(): void
    {
        // Livewire runs this hook after the component's own mount; a country that mount already put back (a saved draft) is kept.
        if ($this->phoneCountry === '') {
            $this->phoneCountry = app(PhoneDefaultCountry::class)->code();
        }
    }

    /**
     * @return array<string, string> ISO region code => "flag name (+code)"
     */
    public function phoneCountryOptions(): array
    {
        $countries = app(PhoneCountries::class);
        $options = $countries->options();

        foreach ($options as $region => $label) {
            $options[$region] = trim($countries->flag($region).' '.$label);
        }

        return $options;
    }

    protected function phoneE164(string $number): ?string
    {
        $known = array_key_exists($this->phoneCountry, $this->phoneCountryOptions());

        return app(PhoneNormalizer::class)->toE164($number, $known ? $this->phoneCountry : null);
    }
}
