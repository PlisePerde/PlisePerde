<?php

declare(strict_types=1);

/*
| The product wizard's own words.
*/
return [
    'variant' => 'Variante',
    'noscript' => 'Zur Konfiguration eines Maßartikels muss JavaScript in Ihrem Browser aktiviert sein.',
    'network' => 'Keine Verbindung: Der Preis wurde nicht aktualisiert. Wir versuchen es erneut.',
    'edit_notice' => 'Sie bearbeiten eine Position Ihres Warenkorbs. Beim Speichern ersetzt die neue Position die alte.',
    'edit_gone' => 'Die Position, die Sie bearbeiten wollten, ist nicht in Ihrem Warenkorb.',
    'update_line' => 'Position aktualisieren',
    'line_updated' => 'Die Position im Warenkorb wurde aktualisiert.',
    'product_gone' => 'Dieser Artikel ist nicht mehr erhältlich.',
    'fabric_gone' => 'Der gewählte Stoff ist nicht mehr erhältlich.',
    'choice_gone' => 'Eine Auswahl aus diesem Link wird nicht mehr angeboten.',
    'guide_open' => 'Wie messe ich richtig?',
    'sold_out' => 'Ausverkauft',
    'invalid_number' => 'Geben Sie ein gültiges Maß ein (z. B. 120 oder 120,5).',
    'length_range' => 'Dieses Maß muss zwischen :min und :max :unit liegen.',
    'area_limit' => 'Mit dieser Auswahl darf die Fläche höchstens :area m² betragen.',
    'value_limits' => 'Maße für :option: Breite :min_width–:max_width cm, Höhe :min_height–:max_height cm.',
    'percent_on' => '+:percent %',
    'percent_off' => '−:percent %',
    'size_value' => ':width × :height cm',
    'not_chosen' => 'Nicht gewählt',
    'reason' => [
        'excludes' => 'Nicht mit :other kombinierbar.',
        'requires' => 'Mit :other nicht verfügbar.',
        'dimension_min' => ['width' => ':option erfordert eine Breite von mindestens :value.', 'height' => ':option erfordert eine Höhe von mindestens :value.', 'area' => ':option erfordert eine Fläche von mindestens :value.'],
        'dimension_max' => ['width' => ':option wird bis :value Breite gefertigt.', 'height' => ':option wird bis :value Höhe gefertigt.', 'area' => ':option wird bis :value Fläche gefertigt.'],
    ],
    'detail' => [
        'title' => 'Preisdetails',
        'base' => 'Grundpreis',
        'option' => 'Aufpreis Option',
        'dealer_discount' => 'Händlerrabatt',
        'campaign' => 'Aktionsrabatt',
        'retail_price' => 'Listenpreis',
    ],
];
