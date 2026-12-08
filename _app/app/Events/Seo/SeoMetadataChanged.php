<?php

declare(strict_types=1);

namespace App\Events\Seo;

use App\Models\SeoMetadata;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The SEO fields or the indexability of one address in one language changed or were removed (SEO-41).
 */
final readonly class SeoMetadataChanged
{
    use Dispatchable;

    public function __construct(public SeoMetadata $row) {}
}
