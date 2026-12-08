<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A postal code in the shape of the address country (config/postal_codes.php); countries without a known shape pass.
 */
final readonly class PostalCode implements ValidationRule
{
    public function __construct(private string $countryCode) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $shape = config()->array('postal_codes.countries')[$this->countryCode] ?? null;

        if (! is_array($shape) || ! is_string($value) || trim($value) === '') {
            return;
        }

        [$pattern, $example] = $shape;

        if (preg_match((string) $pattern, trim($value)) !== 1) {
            $fail('validation.postal_code')->translate(['example' => (string) $example]);
        }
    }
}
