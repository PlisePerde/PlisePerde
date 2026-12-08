<?php

declare(strict_types=1);

return [
    // Private disk (config/filesystems.php) that holds review photos; the public photo route streams them from here (YRM-09).
    'photo_disk' => 'local',

    /*
    | Working lengths used while the matching reviews.* setting is empty (open question Q-39). A value saved in the settings
    | screen wins. The store review body has no setting of its own; this is its only limit.
    */
    'question_max_chars' => 1000,

    // Longest review title (the column holds 150) and body while the reviews.* setting is empty (Q-39).
    'title_max_chars' => 150,

    'body_max_chars' => 4000,

    // Reviews rendered with the product page and added by each "show more" (YRM-22).
    'page_size' => 10,

    // How long the rating summary of a product is cached; moderation forgets it at once (YRM-24).
    'summary_cache_seconds' => 3600,

    // Window of the average question response time shown on the moderation screen (YRM-44).
    'response_time_report_days' => 90,

    // Longest reason a moderator writes when hiding a review (YRM-20).
    'hide_reason_max_chars' => 500,

    'store_review_body_max_chars' => 2000,

    // Days a question vote row (pseudonymous voter_key) is kept (docs/04-database/data-retention.md, YRM-45a).
    'vote_retention_days' => 90,

    /*
    | Query-string name of the "reviews with photos" filter on a product page per language (YRM-21, URL-42). A filtered address is
    | noindex and its canonical is the plain product address (URL-44). The value that switches it on is `1`.
    */
    'photos_query' => ['tr' => 'foto', 'en' => 'photos', 'de' => 'fotos', 'fr' => 'photos', 'nl' => 'fotos'],

    'photos_query_on' => '1',

    // A run of digits (spaces, dots, dashes and brackets allowed) with at least this many digits reads as a phone number and is masked
    // on the public pages (C-002).
    'mask_phone_min_digits' => 10,

    // Numbers that are not phone numbers although they are long runs of digits: a date ("12.11.2026", "12-11-2026") and an order number
    // ("PP-2026-1234567"). They are set aside before phone numbers are looked for and put back unchanged (code review, tur 5).
    'unmasked_number_patterns' => [
        '/(?<![\p{N}])(?:0?[1-9]|[12]\d|3[01])[.\/\-](?:0?[1-9]|1[0-2])[.\/\-]20\d{2}(?![\p{N}])/u',
        '/(?<![\p{L}\p{N}])[\p{L}]{2,6}[\-\s._]?20\d{2}[\-\s._]?\d{1,12}(?![\p{N}])/u',
    ],

    // A bare address without a scheme ("baska-site.com") ends in one of these and is masked like a web address (G-04).
    'masked_domain_suffixes' => ['com', 'net', 'org', 'info', 'biz', 'tr', 'shop', 'store', 'online', 'site'],

    // Digits spelled out as words ("sıfır beş üç iki ...") count as a phone number once `mask_phone_min_digits` of them follow each other (G-04).
    'spelled_digit_words' => ['sıfır', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz', 'zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'],

    'contact_mask' => '•••',
];
