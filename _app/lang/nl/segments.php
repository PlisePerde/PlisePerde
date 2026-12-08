<?php

declare(strict_types=1);

return [
    'title' => 'Klantsegmenten',
    'name' => 'Naam',
    'code' => 'Code',
    'match_mode' => 'Overeenkomst',
    'modes' => ['all' => 'Alle regels', 'any' => 'Een willekeurige regel'],
    'active' => 'Actief',
    'rules' => 'Regels',
    'add_rule' => 'Regel toevoegen',
    'metric' => 'Maatstaf',
    'metrics' => [
        'first_order' => 'Eerste aankoop (1 = nog geen bestelling)',
        'order_count' => 'Aantal bestellingen',
        'total_spent_minor' => 'Totaal besteed (:currency, incl. btw)',
        'last_order_days_ago' => 'Dagen sinds de laatste bestelling',
        'customer_group' => 'Klantgroep',
        'has_consent' => 'E-mailtoestemming aanwezig (1 = ja)',
    ],
    'operator' => 'Operator',
    'operators' => ['eq' => 'Gelijk aan', 'gte' => 'Minstens', 'lte' => 'Hoogstens'],
    'value' => 'Waarde',
    'customer_group' => 'Klantgroep',
    'window_days' => 'Laatste dagen (leeg = volledige periode)',
    'members' => 'Leden',
    'last_computed' => 'Laatst berekend',
    'recompute' => 'Opnieuw berekenen',
    'recomputed' => '{1} :count klant zit in het segment.|[0,*] :count klanten zitten in het segment.',
];
