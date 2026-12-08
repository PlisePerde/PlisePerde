<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Customers\TaxNumberCheck;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Turkish company tax number whose last digit matches the check-digit algorithm (C-001). It only says the number is well formed; the
 * 10-digit shape itself is checked by the regex next to it. An empty value passes: required-ness is the form's own rule.
 */
final readonly class TurkishTaxNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return;
        }

        if (TaxNumberCheck::of((string) $value) === TaxNumberCheck::INVALID) {
            $fail('validation.tax_number')->translate();
        }
    }
}
