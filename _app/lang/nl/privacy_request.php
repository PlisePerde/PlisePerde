<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Bevestig uw verzoek over persoonsgegevens',
        'heading' => 'Bevestig uw verzoek',
        'body' => 'We hebben een verzoek over uw persoonsgegevens ontvangen. Klik binnen :hours uur op de knop hieronder om te bevestigen dat het verzoek van u afkomstig is. Hebt u dit verzoek niet ingediend, dan kunt u dit bericht negeren.|We hebben een verzoek over uw persoonsgegevens ontvangen. Klik binnen :hours uur op de knop hieronder om te bevestigen dat het verzoek van u afkomstig is. Hebt u dit verzoek niet ingediend, dan kunt u dit bericht negeren.',
        'button' => 'Mijn verzoek bevestigen',
        'footer' => 'Verzonden namens :brand.',
    ],
    'form' => [
        'title' => 'Verzoek over persoonsgegevens',
        'intro' => 'Gebruik dit formulier om uw rechten uit te oefenen op grond van de KVKK (Turkse wet bescherming persoonsgegevens). We sturen een bevestigingslink naar uw e-mailadres om uw identiteit te controleren.',
        'email' => 'E-mailadres',
        'kind' => 'Soort verzoek',
        'kinds' => [
            'portability' => 'Ik wil mijn gegevens in een overdraagbaar formaat',
            'recipients' => 'Ik wil weten met wie mijn gegevens zijn gedeeld',
            'notify_recipients' => 'Ik wil dat de ontvangers van mijn gegevens van de rectificatie of verwijdering op de hoogte worden gesteld',
            'restriction' => 'Ik wil de verwerking van mijn gegevens laten beperken',
            'export' => 'Ik wil een kopie van mijn gegevens',
            'erasure' => 'Ik wil dat mijn gegevens worden verwijderd',
            'rectification' => 'Ik wil dat mijn gegevens worden gecorrigeerd',
            'objection' => 'Ik maak bezwaar tegen de verwerking van mijn gegevens',
        ],
        'description' => 'Toelichting (optioneel)',
        'submit' => 'Verzoek versturen',
        'sent' => 'We hebben uw verzoek ontvangen en een bevestigingslink naar uw e-mailadres gestuurd; uw verzoek wordt in behandeling genomen zodra u op de link klikt.',
        'too_many' => 'Te veel pogingen. Probeer het zo meteen opnieuw.',
    ],
    'verified' => [
        'title' => 'Verzoek bevestigd',
        'ask' => 'Bevestigt u dat dit e-mailadres van u is en dat u dit verzoek hebt ingediend?',
        'button' => 'Ja, ik bevestig',
        'ok' => 'U hebt uw verzoek bevestigd. U ontvangt binnen de wettelijke termijn een reactie van ons.',
        'bad' => 'Deze bevestigingslink is ongeldig of verlopen. Dien uw verzoek opnieuw in.',
    ],
    'staff' => [
        'review_free_text' => '{1} Het verwijderde account (:reference) heeft :count gepubliceerde beoordeling of vraag; controleer de tekst op persoonsgegevens.|[2,*] Het verwijderde account (:reference) heeft :count gepubliceerde beoordelingen of vragen; controleer de teksten op persoonsgegevens.',
        'due_soon' => '{1} De termijn voor een verzoek over persoonsgegevens verstrijkt over :days dag (uiterlijk :date).|[0,*] De termijn voor een verzoek over persoonsgegevens verstrijkt over :days dagen (uiterlijk :date).',
        'overdue' => 'De wettelijke reactietermijn voor een verzoek over persoonsgegevens is verstreken (uiterlijk :date).',
    ],
];
