<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Adding a language (docs/02-architecture/multilingual.md section 9)
|--------------------------------------------------------------------------
| Interface texts live in lang/{code}/; the tables below are language data kept in configuration files. A language cannot
| be switched on while one of them has no entry for it (App\Services\Localization\LocaleReadiness; NewLocaleChecklistTest
| reads the same list). `*` stands for every entry of the table in front of it.
*/

return [
    'per_language_tables' => [
        'store_pages.pages.*.slugs',
        'legal.pages.*',
        'token_pages.*.slugs',
        'newsletter.confirm_slugs',
        'privacy.download_slugs',
        'whatsapp.languages',
        'wizard.query',
        'ai.style_rules',
    ],

    // Tables that hold only the other languages: the main language's entries live elsewhere (`urls.customer_panel`, ADR-0754).
    'prefixed_language_tables' => [
        'urls.panel_pages.*',
    ],
];
