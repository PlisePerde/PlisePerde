<?php

declare(strict_types=1);

namespace App\Data\Media;

/**
 * One storefront picture: the address shown by default, a small one for thumbnails, every generated width as `srcset` and the
 * real proportions of the shown file, so the browser reserves the right box (content-media.md ICR-31).
 */
final readonly class ResponsiveImage
{
    public function __construct(
        public string $url,
        public string $thumb,
        public string $srcset,
        public int $width,
        public int $height,
        public string $alt = '',
        public string $title = '',
    ) {}
}
