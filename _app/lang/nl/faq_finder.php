<?php

declare(strict_types=1);

return [
    'intro' => 'Eén zoekveld doorzoekt alle vragen en antwoorden op de site: pagina’s, gidsen, categorieën en producten.',
    'count' => '{1} :count vraag|[0,*] :count vragen',
    'search' => [
        'label' => 'Zoeken in de vragen',
        'placeholder' => 'Bijvoorbeeld: montage, meten, levertijd',
        'found' => '{0} Geen passend antwoord.|{1} :count antwoord gevonden.|[2,*] :count antwoorden gevonden.',
        'source' => 'Beantwoord op:',
    ],
    'ask' => [
        'title' => 'Geen antwoord gevonden?',
        'text' => 'De vraag gaat naar het team; het antwoord komt op het opgegeven e-mailadres.',
        'button' => 'Vraag stellen',
    ],
    'empty' => [
        'title' => 'Geen antwoord past bij deze zoekopdracht',
        'text' => 'De vraag naar het team sturen duurt een minuut. Het antwoord gaat naar het opgegeven e-mailadres.',
    ],
    'form' => [
        'title' => 'Vraag versturen',
        'text' => 'Het antwoord komt per e-mail. Naam en adres verschijnen nooit op de site.',
        'question' => 'Vraag',
        'name' => 'Voor- en achternaam',
        'email' => 'E-mail',
        'email_hint' => 'Alleen gebruikt om het antwoord te sturen.',
        'submit' => 'Vraag versturen',
        'cancel' => 'Annuleren',
        'sent' => 'De vraag is bij het team aangekomen. Het antwoord gaat naar het opgegeven e-mailadres.',
        'too_many' => 'Te veel vragen in korte tijd. Probeer het iets later opnieuw.',
    ],
];
