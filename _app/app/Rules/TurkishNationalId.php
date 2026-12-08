<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Identity\NationalId;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An optional T.C. identity number: 11 digits that pass the check-digit algorithm (CK-006). An empty value passes; the field is optional. The untouched mask of the stored number passes too.
 */
final readonly class TurkishNationalId implements ValidationRule
{
    /**
     * @param  string|null  $unchangedMask  the masked form of the number already on record: an edit form shows only that, and sending it back untouched means "keep"
     */
    public function __construct(private ?string $unchangedMask = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_scalar($value) || trim((string) $value) === '' || ($this->unchangedMask !== null && (string) $value === $this->unchangedMask)) {
            return;
        }

        if (! NationalId::isValid(NationalId::normalize($value))) {
            $fail('validation.national_id')->translate();
        }
    }
}
