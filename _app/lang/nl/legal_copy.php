<?php

declare(strict_types=1);

return [
    'pending_number' => 'Wordt toegekend bij de bevestiging van de bestelling',
    'public_note' => 'wordt ingevuld bij het plaatsen van de bestelling',
    'payment' => [
        'iyzico' => 'Kaartbetaling (iyzico)',
        'paytr' => 'Kaartbetaling (PayTR)',
        'bank_transfer' => 'Bankoverschrijving',
        'cash_on_delivery' => 'Betalen bij aflevering',
    ],
    'line' => [
        'quantity' => 'Aantal: :count',
        'unit_price' => 'Stukprijs (incl. belastingen): :amount',
        'discount' => 'Korting: :amount',
        'total' => 'Regeltotaal (incl. belastingen): :amount',
        'exempt' => 'Uitgezonderd van het herroepingsrecht (op maat gemaakt)',
        'withdrawable' => 'Herroepingsrecht van toepassing',
    ],
    'services_included' => ':amount (inbegrepen in het subtotaal)',
    'notice' => [
        'exempt' => 'Regel :lines: deze producten worden op maat volgens uw specificaties gemaakt; daarom geldt het herroepingsrecht niet. Uw wettelijke rechten bij gebreken, transportschade en verkeerde levering blijven onverlet.',
        'standard' => '{1} Regel :lines: u kunt de aankoop binnen :days dag na levering zonder opgave van redenen herroepen.|[2,*] Regel :lines: u kunt de aankoop binnen :days dagen na levering zonder opgave van redenen herroepen.',
        'standard_no_days' => 'Regel :lines: u kunt de aankoop binnen de wettelijke termijn na levering zonder opgave van redenen herroepen.',
    ],
    'delivery' => [
        'within' => '{1} Levering uiterlijk binnen :days dag na de besteldatum.|[2,*] Levering uiterlijk binnen :days dagen na de besteldatum.',
        'exceeds' => '{1} (Deze datum ligt meer dan :days dag na de bestelling; houd hier rekening mee voordat u betaalt.)|[2,*] (Deze datum ligt meer dan :days dagen na de bestelling; houd hier rekening mee voordat u betaalt.)',
    ],
];
