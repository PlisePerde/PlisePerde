<?php

declare(strict_types=1);

/*
| Integration status cards (ICR-70).
*/

return [
    'e_invoice_elsewhere' => 'The e-invoice driver and credentials are changed on the e-invoice page only.',
    'open_e_invoice' => 'Open the e-invoice page',
    'instagram' => [
        'title' => 'Instagram feed',
        'state' => 'Status',
        'last_success' => 'Last successful fetch',
        'last_error' => 'Last error',
        'states' => [
            'not_connected' => 'Not connected',
            'connected' => 'Connected',
            'expired' => 'The access token has expired',
            'error' => 'Error; the feed is shown empty',
            'pending' => 'Not fetched yet; waiting for the first fetch',
        ],
    ],
];
