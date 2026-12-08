<?php

declare(strict_types=1);

return [
    'alert' => [
        'succeeded' => 'De betaling van :amount voor bestelling :order is terugbetaald.',
        'unknown' => 'De terugbetaling van de betaling van :amount voor bestelling :order is gestart; de uitkomst is nog niet bekend.',
        'failed' => 'De betaling van :amount voor bestelling :order kon niet worden terugbetaald. Een handmatige terugbetaling is nodig.',
        'manual' => 'De betaling van :amount voor bestelling :order kan niet automatisch worden terugbetaald. Een handmatige terugbetaling is nodig.',
    ],
    'cause' => [
        'order_closed' => 'De betaling kwam binnen nadat de bestelling was geannuleerd of de betaaltermijn was verlopen. De status van de bestelling is niet gewijzigd.',
        'already_paid' => 'De bestelling was al betaald; dit is een tweede afschrijving. De status van de bestelling is niet gewijzigd.',
        'amount_mismatch' => 'Het afgeschreven bedrag wijkt af van het totaal van de bestelling. De bestelling wacht nog op betaling.',
    ],
];
