<?php

declare(strict_types=1);

/*
| The company page of page-map.md. Its text is the shop's own story, so it is seeded as an empty draft: the address is
| reserved for it, an editor writes the text and publishes it. A draft is never served, listed or indexed.
*/
return [
    'kind' => 'standard',
    'status' => 'draft',
    'locales' => [
        'tr' => ['title' => 'Hakkımızda', 'slug' => 'hakkimizda', 'summary' => '', 'blocks' => []],
        'en' => ['title' => 'About Us', 'slug' => 'about-us', 'summary' => '', 'blocks' => []],
        'de' => ['title' => 'Über uns', 'slug' => 'ueber-uns', 'summary' => '', 'blocks' => []],
        'fr' => ['title' => 'À propos', 'slug' => 'a-propos', 'summary' => '', 'blocks' => []],
        'nl' => ['title' => 'Over ons', 'slug' => 'over-ons', 'summary' => '', 'blocks' => []],
    ],
];
