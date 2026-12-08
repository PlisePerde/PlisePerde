<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Reviews\RedactionCheck;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A moderator may only mask or empty a customer's text (see RedactionCheck).
 */
final readonly class MasksOnly implements ValidationRule
{
    public function __construct(private ?string $original) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! RedactionCheck::allows($this->original, is_string($value) ? $value : null)) {
            $fail((string) __('admin_moderation.redact_masks_only'));
        }
    }
}
