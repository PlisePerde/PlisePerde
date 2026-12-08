<?php

declare(strict_types=1);

return [
    'store' => [
        'title' => 'Uw betaling melden',
        'file' => 'Betalingsbewijs',
        'hint' => 'PDF, JPG, PNG of WebP. Upload het betalingsbewijs van uw overschrijving of kies alleen ‘Ik heb betaald’.',
        'upload' => 'Betalingsbewijs uploaden',
        'paid' => 'Ik heb betaald',
        'under_review' => 'Uw betaling is gemeld. Wij bevestigen uw bestelling zodra de overschrijving op onze rekening staat.',
        'rejected' => 'De overschrijving kon niet worden bevestigd. Upload een nieuw betalingsbewijs.',
        'too_many' => 'Te veel pogingen. Probeer het zo meteen opnieuw.',
        'refused' => 'Dit is op dit moment niet mogelijk. Het betalingsbewijs is onleesbaar of te groot, of het toegestane aantal betalingsbewijzen is bereikt.',
    ],
    'admin' => [
        'reused_short' => 'Hetzelfde bestand staat ook bij een andere bestelling',
        'reused_heading' => 'Dit betaalbewijs wordt ook bij een andere bestelling gebruikt',
        'reused' => 'Hetzelfde bestand is ook bij deze bestellingen geüpload: :orders. Controleer de bankmutatie vóór goedkeuring; één overschrijving kan twee bestellingen hebben betaald.',
        'receipts_count' => 'Aantal betalingsbewijzen',
        'review_overdue' => 'Controletermijn verstreken',
        'download' => 'Betalingsbewijs downloaden',
        'choose' => 'Betalingsbewijs',
    ],
];
