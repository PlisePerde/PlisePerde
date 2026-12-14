<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Bevestig uw aanmelding voor de nieuwsbrief',
        'heading' => 'Bevestig uw e-mailadres',
        'body' => 'We hebben een aanmelding voor de nieuwsbrief ontvangen. Klik binnen :hours uur op de knop hieronder om te bevestigen dat u de nieuwsbrief op dit e-mailadres wilt ontvangen. Hebt u zich niet aangemeld, dan kunt u dit bericht negeren.|We hebben een aanmelding voor de nieuwsbrief ontvangen. Klik binnen :hours uur op de knop hieronder om te bevestigen dat u de nieuwsbrief op dit e-mailadres wilt ontvangen. Hebt u zich niet aangemeld, dan kunt u dit bericht negeren.',
        'button' => 'Mijn aanmelding bevestigen',
        'footer' => 'Verzonden namens :brand.',
    ],
    'confirm' => [
        'title' => 'Aanmelding nieuwsbrief bevestigen',
        'ask' => 'Bevestigt u dat u acties en nieuws per e-mail wilt ontvangen?',
        'button' => 'Ja, ik bevestig',
        'done' => 'Bedankt, uw aanmelding voor de nieuwsbrief is bevestigd.',
        'bad' => 'Deze bevestigingslink is ongeldig of verlopen. Meld u opnieuw aan voor de nieuwsbrief.',
    ],
    'form' => [
        'title' => 'Nieuwsbrief',
        'intro' => 'Blijf op de hoogte van nieuwe producten, het dealerprogramma en nieuws uit de sector.',
        'email' => 'Uw e-mailadres',
        'notice' => 'KVKK-informatiebericht',
        'placeholder' => 'naam@bedrijf.com',
        'consent_note' => 'Door u aan te melden, accepteert u het :notice.',
        'submit' => 'Aanmelden',
        'sent' => 'We hebben uw aanmelding ontvangen. Als uw e-mailadres nog niet is aangemeld, hebben we u een bevestigingslink gestuurd; uw aanmelding is voltooid zodra u op de link klikt.',
        'too_many' => 'Te veel pogingen. Probeer het zo meteen opnieuw.',
    ],
];
