<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Returns\IbanValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An IBAN that passes the ISO 13616 length and mod-97 check (IAD-28); the same IbanValidator the refund services use, so a form
 * rejects a typo before the money decision is made.
 */
final class ValidIban implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! app(IbanValidator::class)->isValid($value)) {
            $fail('admin.returns.iban_invalid')->translate();
        }
    }
}
