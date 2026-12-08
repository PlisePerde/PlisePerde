<?php

declare(strict_types=1);

namespace App\Services\Store\Fields;

use Illuminate\Contracts\Config\Repository;

/**
 * The postal code rules of every country the shop knows, shaped for the postal-code-field component: a mask to type into, an
 * example, the keyboard to open and a pattern the browser can test (the PHP delimiters and the `D` flag are removed).
 */
final readonly class PostalCodeRules
{
    public function __construct(private Repository $config) {}

    /**
     * @return array<string, array{mask: string, example: string, inputmode: string, pattern: string}> by country code, `default` included
     */
    public function all(): array
    {
        $rules = ['default' => $this->rule('default')];

        foreach (array_keys($this->config->get('postal-codes.countries', [])) as $country) {
            $rules[(string) $country] = $this->rule((string) $country);
        }

        return $rules;
    }

    /**
     * @param  string  $country  ISO 3166-1 alpha-2 code in capital letters
     * @return array{mask: string, example: string, inputmode: string, pattern: string}
     */
    public function for(string $country): array
    {
        return $this->all()[$country] ?? $this->all()['default'];
    }

    /**
     * @return array{mask: string, example: string, inputmode: string, pattern: string}
     */
    private function rule(string $country): array
    {
        $default = (array) $this->config->get('postal-codes.default');
        $own = $country === 'default' ? [] : (array) $this->config->get('postal-codes.countries.'.$country, []);
        $merged = [...$default, ...$own];
        $pcre = $merged['pattern']
            ?? $this->config->get('customers.address_formats.'.$country.'.postal_code')
            ?? $this->config->get('customers.address_formats.default.postal_code');

        return [
            'mask' => (string) $merged['mask'],
            'example' => (string) $merged['example'],
            'inputmode' => (string) $merged['inputmode'],
            'pattern' => $this->browserPattern((string) $pcre),
        ];
    }

    private function browserPattern(string $pcre): string
    {
        return (string) preg_replace('~^/(.*)/[a-zA-Z]*$~s', '$1', $pcre);
    }
}
