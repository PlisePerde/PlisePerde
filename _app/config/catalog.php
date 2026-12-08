<?php

declare(strict_types=1);

return [
    'publication' => [
        /** A product is not published without its own photos (content-media.md ICR-53). */
        'requires_photo' => (bool) env('CATALOG_PUBLICATION_REQUIRES_PHOTO', true),
    ],
];
