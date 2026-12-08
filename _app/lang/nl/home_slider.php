<?php

declare(strict_types=1);

/*
| The home page slider (spec 065 D): the storefront words, the default slides and the editor fields.
*/

return [
    'label' => 'Uitgelicht',
    'controls' => 'Bediening van de dia’s',
    'default' => [
        'headline' => 'Op maat voor elk raam',
        'intro_text' => 'U geeft breedte en hoogte op; uw gordijn wordt precies op maat gemaakt.',
    ],
    'admin' => [
        'block' => 'Diavoorstelling',
        'autoplay' => 'Automatisch wisselen',
        'autoplay_help' => 'Wacht zolang een bezoeker erop wijst, hem aanraakt of pauzeert. Wisselt niet bij een voorkeur voor minder beweging.',
        'interval' => 'Tijd per dia',
        'seconds' => 's',
        'slides' => 'Dia’s',
        'slides_help' => 'Maximaal :max dia’s. De titel van de eerste zichtbare dia is de paginakop. In een titel wordt {marka} getoond als uw slogan, of zonder slogan als uw merknaam.',
        'add' => 'Dia toevoegen',
        'enabled' => 'Op de site tonen',
        'eyebrow' => 'Bovenkop',
        'title' => 'Titel',
        'text' => 'Tekst',
        'pictures' => 'Afbeeldingen',
        'desktop_image' => 'Afbeelding voor desktop',
        'desktop_image_help' => 'Aanbevolen verhouding 3:2 (bijvoorbeeld 1600 × 1067). Zonder afbeelding wordt een rasterachtergrond getoond.',
        'mobile_image' => 'Afbeelding voor mobiel',
        'mobile_image_help' => 'Aanbevolen verhouding 1:1 (bijvoorbeeld 960 × 960). Leeg wordt de desktopafbeelding bijgesneden.',
        'image_alt' => 'Alternatieve tekst van de afbeelding',
        'image_alt_help' => 'Beschrijf de afbeelding in deze taal in één zin; schermlezers lezen die voor.',
        'buttons' => ['primary' => 'Eerste knop', 'secondary' => 'Tweede knop'],
        'button_label' => 'Tekst op de knop',
        'button_url' => 'Link van de knop',
        'untitled' => 'Nieuwe dia',
        'off_label' => ':title (uit)',
        'defaults_help' => 'Heeft de gekozen taal nog geen diavoorstelling, dan komt die bovenaan; de overige standaardonderdelen komen onderaan. Op de site verandert niets tot u publiceert.',
        'upload' => [
            'title' => 'Afbeelding uploaden',
            'file' => 'Afbeeldingsbestand',
            'name' => 'Naam van de afbeelding',
            'name_help' => 'Een naam die de afbeelding beschrijft (bijvoorbeeld plisse-gordijn-woonkamer). Dit wordt de bestandsnaam. De afbeelding verschijnt zodra de kleinere kopieën klaar zijn.',
            'duplicate' => 'Deze afbeelding stond al in de bibliotheek; dat item is gekozen: :file',
        ],
    ],
];
