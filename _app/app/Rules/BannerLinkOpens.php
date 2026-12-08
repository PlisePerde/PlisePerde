<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Redirect;
use App\Services\Content\InternalLinks;
use App\Services\Routing\InternalLinkCheck;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A campaign button that points to a page of this shop must lead to a page that opens (or is redirected); a typed slug that
 * does not exist would put a 404 on the home page (TD-021). Links to other sites are not judged.
 */
final readonly class BannerLinkOpens implements ValidationRule
{
    /**
     * @param  string  $locale  the language of the banner text the link belongs to
     */
    public function __construct(private string $locale) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $check = app(InternalLinkCheck::class);
        $path = $check->pathOf(app(InternalLinks::class)->canonical($value, $this->locale));

        if ($path === null) {
            return;
        }

        if (! $check->opens($path) && ! Redirect::query()->where('source_path', $path)->exists()) {
            $fail('order_ops.links.target_missing')->translate();
        }
    }
}
