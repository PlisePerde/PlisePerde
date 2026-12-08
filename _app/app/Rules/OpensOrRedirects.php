<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Redirect;
use App\Services\Routing\InternalLinkCheck;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A redirect target must lead somewhere: a page that opens, or an address that is itself redirected (the chain is then
 * shortened when saved). A typing mistake would otherwise send visitors from one missing page to another.
 */
final readonly class OpensOrRedirects implements ValidationRule
{
    /**
     * @param  string|null  $stored  the saved target: left as it is, it is not judged again, so other fields stay editable
     */
    public function __construct(private ?string $stored = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || $value === $this->stored || ! str_starts_with($value, '/')) {
            return;
        }

        if (! app(InternalLinkCheck::class)->opens($value) && ! Redirect::query()->where('source_path', $value)->exists()) {
            $fail('order_ops.links.target_missing')->translate();
        }
    }
}
