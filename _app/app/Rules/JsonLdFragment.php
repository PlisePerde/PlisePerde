<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Seo\SchemaOverrideParser;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * A hand-written JSON-LD node for the SEO panel; the reason of a refusal is a message of `seo_extra.schema_errors`.
 */
final readonly class JsonLdFragment implements ValidationRule
{
    public function __construct(private SchemaOverrideParser $parser) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $this->parser->parse(is_string($value) ? $value : null);
        } catch (InvalidArgumentException $exception) {
            $fail((string) __('seo_extra.schema_errors.'.$exception->getMessage()));
        }
    }
}
