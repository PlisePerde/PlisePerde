<?php

declare(strict_types=1);

/*
| The product wizard's own words.
*/
return [
    'variant' => 'Variant',
    'noscript' => 'Voor het samenstellen van een product op maat moet JavaScript in uw browser aanstaan.',
    'network' => 'Geen verbinding: de prijs is niet bijgewerkt. We proberen het opnieuw.',
    'edit_notice' => 'U bewerkt een regel in uw winkelwagen. Bij het opslaan vervangt de nieuwe regel de oude.',
    'edit_gone' => 'De regel die u wilde bewerken, staat niet in uw winkelwagen.',
    'update_line' => 'Regel bijwerken',
    'line_updated' => 'De regel in de winkelwagen is bijgewerkt.',
    'product_gone' => 'Dit product is niet meer te koop.',
    'fabric_gone' => 'De gekozen stof is niet meer te koop.',
    'choice_gone' => 'Een keuze uit deze link wordt niet meer aangeboden.',
    'guide_open' => 'Hoe meet ik op?',
    'sold_out' => 'Uitverkocht',
    'invalid_number' => 'Voer een geldige maat in (bijvoorbeeld 120 of 120,5).',
    'length_range' => 'Deze maat moet tussen :min en :max :unit liggen.',
    'area_limit' => 'Met deze keuzes mag het oppervlak hoogstens :area m² zijn.',
    'value_limits' => 'Maat voor :option: breedte :min_width–:max_width cm, hoogte :min_height–:max_height cm.',
    'percent_on' => '+:percent%',
    'percent_off' => '−:percent%',
    'size_value' => ':width × :height cm',
    'not_chosen' => 'Niet gekozen',
    'reason' => [
        'excludes' => 'Niet te combineren met :other.',
        'requires' => 'Niet beschikbaar met :other.',
        'dimension_min' => ['width' => ':option vraagt een breedte van minstens :value.', 'height' => ':option vraagt een hoogte van minstens :value.', 'area' => ':option vraagt een oppervlak van minstens :value.'],
        'dimension_max' => ['width' => ':option wordt tot :value breed gemaakt.', 'height' => ':option wordt tot :value hoog gemaakt.', 'area' => ':option wordt tot een oppervlak van :value gemaakt.'],
    ],
    'detail' => [
        'title' => 'Prijsopbouw',
        'base' => 'Basisprijs',
        'option' => 'Meerprijs optie',
        'dealer_discount' => 'Dealerkorting',
        'campaign' => 'Actiekorting',
        'retail_price' => 'Adviesprijs',
    ],
];
