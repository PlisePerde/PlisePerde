<?php

declare(strict_types=1);

return [
    'contract_not_filled' => [
        'title' => 'Ein Vertrag konnte nicht ausgefüllt werden, Bestellungen werden abgelehnt',
        'body' => ':detail',
    ],
    'copy_failed' => [
        'title' => 'Eine Vertragskopie konnte nicht erstellt werden',
        'body' => 'Die Bestellung :order ist gültig, aber die PDF-Kopie des Vertrags konnte nicht erstellt werden. Prüfen Sie die Warteschlange und die PDF-Erzeugung.',
    ],
];
