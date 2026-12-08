<?php

declare(strict_types=1);

return [
    'contract_not_filled' => [
        'title' => 'Een contract kon niet worden ingevuld, bestellingen worden geweigerd',
        'body' => ':detail',
    ],
    'copy_failed' => [
        'title' => 'Een contractkopie kon niet worden gemaakt',
        'body' => 'Bestelling :order is geldig, maar de pdf-kopie van het contract kon niet worden gemaakt. Controleer de wachtrij en de pdf-generator.',
    ],
];
