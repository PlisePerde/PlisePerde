<?php

declare(strict_types=1);

return [
    'payment_link' => [
        'subject' => 'Betaallink voor uw bestelling: :number',
        'body' => 'Uw bestelling :number wacht op betaling. Via onderstaande link betaalt u veilig met uw kaart. De link is tijdelijk geldig en alleen voor u bedoeld; deel hem niet met anderen.',
        'button' => 'Betaling voltooien',
    ],
    'service_request_status' => [
        'subject' => 'Uw serviceaanvraag: :status',
        'body' => 'Uw serviceaanvraag heeft nu de status: :status.',
        'button' => 'Mijn aanvraag bekijken',
    ],
    'bounced' => ['title' => 'Uw e-mailadres is niet bereikbaar', 'body' => 'Onze e-mails zijn onbestelbaar teruggekomen. Werk uw adres bij zodat u bestelberichten ontvangt.', 'link' => 'Mijn adres bijwerken'],
];
