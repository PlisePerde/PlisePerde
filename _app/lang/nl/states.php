<?php

declare(strict_types=1);

// Statuspanelen, afbeeldingsvervanger, herhaalblok en asynchroon gebied.
return [
    'variants' => [
        'empty' => ['title' => 'Nog niets te zien', 'message' => 'Zodra er iets te tonen is, verschijnt het hier.'],
        'no_results' => ['title' => 'Geen resultaten gevonden', 'message' => 'Probeer een andere zoekterm of haal een paar filters weg.'],
        'error' => ['title' => 'Er ging iets mis', 'message' => 'We konden uw verzoek niet afronden. Probeer het opnieuw.'],
        'offline' => ['title' => 'U bent offline', 'message' => 'Controleer uw internetverbinding en probeer het opnieuw.'],
        'maintenance' => ['title' => 'We voeren onderhoud uit', 'message' => 'De winkel wordt bijgewerkt en is binnenkort weer open.'],
        'forbidden' => ['title' => 'Geen toegang', 'message' => 'Met uw account kunt u deze pagina niet openen. Log in met een ander account of neem contact met ons op.'],
        'session_expired' => ['title' => 'Uw sessie is verlopen', 'message' => 'Voor uw veiligheid bent u uitgelogd. Log opnieuw in om verder te gaan.'],
        'not_found' => ['title' => 'Pagina niet gevonden', 'message' => 'De pagina is mogelijk verplaatst of het adres bevat een typefout.'],
        'partial_failure' => ['title' => 'Een deel van deze pagina kon niet laden', 'message' => 'De rest van de pagina werkt. Probeer dit deel opnieuw te laden.'],
        'rate_limited' => ['title' => 'Te veel pogingen', 'message' => 'Wacht even voordat u het opnieuw probeert.'],
    ],
    'retry' => 'Opnieuw proberen',
    'retrying' => 'Opnieuw aan het proberen',
    'report' => 'Probleem melden',
    'image' => ['unavailable' => 'Afbeelding niet beschikbaar', 'reload' => 'Afbeelding opnieuw laden'],
    'async' => ['loading' => 'Laden'],
    'retry_block' => ['message' => 'Dit deel kon niet worden geladen.'],
];
