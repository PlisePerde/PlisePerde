<?php

declare(strict_types=1);

return [
    'open' => 'Details bekijken',
    'sample_reason' => 'De stoflevering is vertraagd.',
    'footer' => ':brand · Dit bericht gaat over uw aanvraag of bestelling.',
    'cannot_fulfil' => [
        'subject' => 'Uw bestelling kan niet worden uitgevoerd, :number',
        'heading' => 'Uw bestelling kan niet worden uitgevoerd',
        'body' => 'Wij kunnen bestelling :number niet uitvoeren. Reden: :reason Uw betalingen worden binnen :days dagen na deze melding terugbetaald.',
    ],
    'privacy_request_rejected' => [
        'subject' => 'Over uw verzoek over persoonsgegevens',
        'heading' => 'Wij konden uw verzoek niet afhandelen',
        'body' => 'Omdat wij niet konden vaststellen dat het verzoek van u komt, zijn er geen gegevens gedeeld en is er niets gewijzigd. Reden: :reason U kunt opnieuw een verzoek indienen en uw identiteit aantonen.',
    ],
    'privacy_request_answered' => [
        'subject' => 'Uw privacyverzoek is beantwoord',
        'heading' => 'Uw verzoek is afgehandeld',
        'body' => 'Verzoeknummer: :number. Ons antwoord: :answer',
    ],
    'privacy_request_refused' => [
        'subject' => 'Over uw privacyverzoek',
        'heading' => 'Uw verzoek is afgewezen',
        'body' => 'Verzoeknummer: :number. Ons gemotiveerde antwoord: :answer',
    ],
    'erasure_waiting' => [
        'subject' => 'Wij hebben uw verwijderingsverzoek ontvangen',
        'heading' => 'Het verwijderen van uw account staat in de wacht',
        'body' => 'Uw account kan nog niet worden verwijderd omdat een bestelling, een retour- of serviceaanvraag of een terugbetaling nog openstaat. Uw verzoek is geregistreerd; zodra dit is afgerond, wordt het account verwijderd en hoort u van ons.',
    ],
];
