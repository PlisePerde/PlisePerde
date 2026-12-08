<?php

declare(strict_types=1);

// Optional customer mails: installation completed (CK-028), packed, partial shipment, newsletter welcome.
return [
    'installation' => [
        'subject' => 'Uw montage is afgerond',
        'heading' => 'Uw montage is afgerond',
        'body' => 'Ons montageteam heeft het werk afgerond. De afleverbon ontvangt u in een aparte e-mail; heeft u vragen, antwoord dan gewoon op dit bericht.',
        'satisfaction' => 'Als u uw ervaring met ons deelt, helpt u ons onze service te verbeteren.',
        'action' => 'Deel Uw Ervaring',
        'footer' => ':brand · Dit bericht informeert u over uw afgeronde montagebezoek.',
    ],
    'packed' => [
        'subject' => 'Uw bestelling is klaar: :number',
        'heading' => 'Uw bestelling is ingepakt',
        'body' => 'Uw bestelling (:number) is ingepakt en klaar voor verzending. Zodra het pakket bij de vervoerder is afgegeven, laten we u opnieuw iets weten, met de trackinggegevens.',
    ],
    'partial' => [
        'subject' => 'Een deel van uw bestelling is onderweg: :number',
        'heading' => 'Een deel van uw bestelling is verzonden',
        'body' => 'Een deel van uw bestelling (:number) is met trackingnummer :tracking aan de vervoerder overgedragen. De overige artikelen worden apart verzonden; per zending laten we het u weten.',
    ],
    'newsletter_welcome' => [
        'subject' => 'Welkom bij onze nieuwsbrief',
        'heading' => 'Welkom bij onze nieuwsbrief',
        'body' => 'Bedankt voor uw aanmelding. U hoort voortaan over nieuwe producten en aanbiedingen. U kunt zich op elk moment afmelden.',
        'unsubscribe' => 'Afmelden',
        'footer' => ':brand · U ontvangt dit commerciële bericht met uw toestemming.',
    ],
];
