<?php

declare(strict_types=1);

/*
| Integration status cards (ICR-70).
*/

return [
    'e_invoice_elsewhere' => 'Stuurprogramma en toegangsgegevens voor e-facturen wijzigt u alleen op de e-factuurpagina.',
    'open_e_invoice' => 'E-factuurpagina openen',
    'instagram' => [
        'title' => 'Instagram-feed',
        'state' => 'Status',
        'last_success' => 'Laatste geslaagde ophaalactie',
        'last_error' => 'Laatste fout',
        'states' => [
            'not_connected' => 'Niet verbonden',
            'connected' => 'Verbonden',
            'expired' => 'Het toegangstoken is verlopen',
            'error' => 'Fout; de feed wordt leeg getoond',
            'pending' => 'Nog niet opgehaald; de eerste ophaalactie wordt afgewacht',
        ],
    ],
];
