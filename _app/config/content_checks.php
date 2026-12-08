<?php

declare(strict_types=1);

return [
    // A key guide not touched for this long is listed as possibly out of date (BV-04).
    'stale_after_months' => 12,

    // AI-27: a product, category or guide text states at least this many facts a reader can measure (a number with a unit).
    'measurable_minimum_facts' => 1,

    // Units that make a number a measurable fact, in every language of the shop (lower case; matched right after the number).
    'measurable_units' => [
        'mm', 'cm', 'm', 'm2', 'm²', 'kg', 'g', 'g/m²', 'g/m2', '%', '°c', 'db',
        'gün', 'iş günü', 'saat', 'dakika', 'dk', 'yıl', 'ay', 'adet',
        'day', 'days', 'working day', 'working days', 'business days', 'hour', 'hours', 'minutes', 'year', 'years', 'month', 'months', 'pieces',
        'tag', 'tage', 'werktage', 'arbeitstage', 'stunden', 'minuten', 'jahre', 'monate', 'stück',
        'jour', 'jours', 'jours ouvrés', 'jours ouvrables', 'heures', 'an', 'ans', 'mois', 'pièces',
        'dag', 'dagen', 'werkdagen', 'uur', 'minuten', 'jaar', 'maanden', 'stuks',
    ],
];
