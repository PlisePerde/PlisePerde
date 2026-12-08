<?php

declare(strict_types=1);

// Customer e-mails about a package.
return [
    'handed_over' => [
        'subject' => 'Ihr Paket ist beim Versanddienstleister, :number',
        'heading' => 'Ihr Paket ist unterwegs',
        'body' => 'Das Paket mit der Sendungsnummer :tracking zur Bestellung :number wurde dem Versanddienstleister übergeben.',
    ],
    'out_for_delivery' => [
        'subject' => 'Ihr Paket wird zugestellt, :number',
        'heading' => 'Ihr Paket kommt heute',
        'body' => 'Das Paket mit der Sendungsnummer :tracking zur Bestellung :number ist in der Zustellung. Bitte sorgen Sie dafür, dass jemand an der Lieferadresse ist.',
    ],
    'delivered' => [
        'subject' => 'Ihr Paket wurde zugestellt, :number',
        'heading' => 'Ihr Paket wurde zugestellt',
        'body' => 'Das Paket mit der Sendungsnummer :tracking zur Bestellung :number wurde zugestellt.',
    ],
    'delivery_failed' => [
        'subject' => 'Ihr Paket konnte nicht zugestellt werden, :number',
        'heading' => 'Zustellung nicht möglich',
        'body' => 'Das Paket mit der Sendungsnummer :tracking zur Bestellung :number konnte nicht zugestellt werden. Wenden Sie sich an den Versanddienstleister oder an uns.',
    ],
];
