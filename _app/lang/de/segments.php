<?php

declare(strict_types=1);

return [
    'title' => 'Kundensegmente',
    'name' => 'Name',
    'code' => 'Code',
    'match_mode' => 'Übereinstimmung',
    'modes' => ['all' => 'Alle Regeln', 'any' => 'Beliebige Regel'],
    'active' => 'Aktiv',
    'rules' => 'Regeln',
    'add_rule' => 'Regel hinzufügen',
    'metric' => 'Messgröße',
    'metrics' => [
        'first_order' => 'Erster Kauf (1 = noch keine Bestellung)',
        'order_count' => 'Anzahl der Bestellungen',
        'total_spent_minor' => 'Gesamtausgaben (:currency, inkl. MwSt.)',
        'last_order_days_ago' => 'Tage seit der letzten Bestellung',
        'customer_group' => 'Kundengruppe',
        'has_consent' => 'E-Mail-Einwilligung vorhanden (1 = ja)',
    ],
    'operator' => 'Operator',
    'operators' => ['eq' => 'Gleich', 'gte' => 'Mindestens', 'lte' => 'Höchstens'],
    'value' => 'Wert',
    'customer_group' => 'Kundengruppe',
    'window_days' => 'Letzte Tage (leer bedeutet gesamte Zeit)',
    'members' => 'Kunden',
    'last_computed' => 'Zuletzt berechnet',
    'recompute' => 'Neu berechnen',
    'recomputed' => '{1} :count Kunde ist im Segment.|[0,*] :count Kunden sind im Segment.',
];
