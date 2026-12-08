<?php

declare(strict_types=1);

namespace App\Data\Seo;

/**
 * A share picture: its absolute address and the text a screen reader gets for it (`og:image:alt`, SEO-29).
 */
final readonly class ShareImage
{
    public function __construct(public string $url, public string $alt) {}
}
