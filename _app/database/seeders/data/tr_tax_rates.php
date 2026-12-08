<?php

declare(strict_types=1);

/**
 * Statutory Turkish VAT (KDV) rates per tax class, seeded for the `tr` zone only (SED-08, BLG-28). `rate` is [numerator, denominator];
 * `valid_from` is the date the rate took effect. The accountant confirms the class mapping before go-live; the administrator changes
 * rates in the panel afterwards (a changed rate adds a new row, history is never edited).
 */
return [
    'valid_from' => '2023-07-10 00:00:00',
    'rates' => [
        'standard' => [20, 100],
        'reduced' => [10, 100],
        'service' => [20, 100],
        'exempt' => [0, 100],
    ],
];
