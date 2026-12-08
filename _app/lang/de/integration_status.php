<?php

declare(strict_types=1);

/*
| Integration status cards (ICR-70).
*/

return [
    'e_invoice_elsewhere' => 'Treiber und Zugangsdaten der E-Rechnung werden nur auf der E-Rechnungs-Seite geändert.',
    'open_e_invoice' => 'E-Rechnungs-Seite öffnen',
    'instagram' => [
        'title' => 'Instagram-Feed',
        'state' => 'Status',
        'last_success' => 'Letzter erfolgreicher Abruf',
        'last_error' => 'Letzter Fehler',
        'states' => [
            'not_connected' => 'Nicht verbunden',
            'connected' => 'Verbunden',
            'expired' => 'Das Zugriffstoken ist abgelaufen',
            'error' => 'Fehler; der Feed wird leer angezeigt',
            'pending' => 'Noch nicht abgerufen; der erste Abruf steht aus',
        ],
    ],
];
