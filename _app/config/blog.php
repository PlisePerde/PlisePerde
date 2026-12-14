<?php

declare(strict_types=1);

return [
    // Posts on one page of the blog index (ADR 0150).
    'per_page' => 16,

    // Posts in the blog feed of a language (spec 093).
    'feed_items' => 30,

    // Reading speed the reading time of a post is counted at.
    'words_per_minute' => 200,
];
