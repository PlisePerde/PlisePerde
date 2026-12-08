<?php

declare(strict_types=1);

/**
 * Turkish regional standard of the shop (user decision 27.11.2026; docs/01-rules/turkish-writing.md): Gregorian calendar, weeks
 * start on Monday, dates are DD.MM.YYYY, the clock is 24-hour HH:mm and the shop's wall clock is always Europe/Istanbul
 * (UTC+03:00 all year, no daylight saving). Data stays stored in UTC (docs/04-database/contract.md); only display and input convert.
 */
return [
    'timezone' => 'Europe/Istanbul',

    // PHP patterns used by the panels.
    'date_format' => 'd.m.Y',
    'time_format' => 'H:i',
    'date_time_format' => 'd.m.Y H:i',
    // Short axis and calendar labels that stand next to a visible year.
    'day_month_format' => 'd.m',

    // The member panel's patterns in every other language (translation.md section 6); a language without an entry reads the patterns above.
    'localized_formats' => [
        'en' => ['date_format' => 'm/d/Y', 'time_format' => 'g:i A', 'date_time_format' => 'm/d/Y g:i A'],
        'de' => ['date_format' => 'd.m.Y', 'time_format' => 'H:i', 'date_time_format' => 'd.m.Y H:i'],
        'fr' => ['date_format' => 'd/m/Y', 'time_format' => 'H:i', 'date_time_format' => 'd/m/Y H:i'],
        'nl' => ['date_format' => 'd-m-Y', 'time_format' => 'H:i', 'date_time_format' => 'd-m-Y H:i'],
    ],

    // Carbon `isoFormat` presets of the default language: numeric dates also for the long presets, which would spell the month out.
    'locale' => 'tr',
    'iso_formats' => [
        'LT' => 'HH:mm',
        'LTS' => 'HH:mm:ss',
        'L' => 'DD.MM.YYYY',
        'LL' => 'DD.MM.YYYY',
        'LLL' => 'DD.MM.YYYY HH:mm',
        'LLLL' => 'DD.MM.YYYY dddd HH:mm',
    ],
];
