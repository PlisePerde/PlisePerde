<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Free text the customer types (cart and order notes, address directions) carries no HTML (SPT-11): anything that reads as a tag or
 * an HTML comment is refused, while a plain "<" or ">" in a sentence ("genişlik < 100 cm") stays allowed.
 */
final class PlainText implements ValidationRule
{
    private const string MARKUP = '/<\s*(?:\/\s*)?[a-z!?]/i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match(self::MARKUP, $value) === 1) {
            $fail('checkout_flow.no_html')->translate();
        }
    }
}
