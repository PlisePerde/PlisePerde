<?php

declare(strict_types=1);

return [
    'shipping_service' => 'Standardversand',
    'quick_filters' => 'Schnellfilter',
    'params' => [
        'features' => 'merkmal',
        'color' => 'farbe', 'light' => 'licht', 'mechanism' => 'mechanik', 'fabric' => 'stoff', 'mounting' => 'montage',
        'min' => 'min', 'max' => 'max', 'stock' => 'lager', 'sale' => 'aktion', 'rating' => 'bewertung',
        'width' => 'breite', 'height' => 'hoehe', 'sort' => 'sortierung', 'page' => 'seite',
    ],
    'sort_values' => [
        'recommended' => 'empfohlen', 'best_selling' => 'bestseller', 'newest' => 'neu',
        'price_asc' => 'preis-aufsteigend', 'price_desc' => 'preis-absteigend', 'rating' => 'bewertung',
    ],
    'light_values' => ['sheer' => 'transparent', 'semi_blackout' => 'halb-verdunkelnd', 'blackout' => 'verdunkelnd'],
    'light_labels' => ['sheer' => 'Transparent', 'semi_blackout' => 'Halb verdunkelnd', 'blackout' => 'Verdunkelnd'],
    'groups' => [
        'features' => 'Merkmale',
        'color' => 'Farbe', 'light' => 'Lichtdurchlässigkeit', 'mechanism' => 'Bedienung', 'fabric' => 'Stoff', 'mounting' => 'Montageart',
        'price' => 'Preis (:currency)', 'availability' => 'Verfügbarkeit und Angebote', 'rating' => 'Bewertung', 'size' => 'Passend zu meinen Maßen',
    ],
    'sorts' => [
        'recommended' => 'Empfohlen', 'best_selling' => 'Bestseller', 'newest' => 'Neueste',
        'price_asc' => 'Preis: aufsteigend', 'price_desc' => 'Preis: absteigend', 'rating' => 'Beste Bewertung',
    ],
    'in_stock' => 'Nur verfügbare Artikel',
    'on_sale' => 'In Aktion',
    'rating_from' => '{1} Ab :stars Stern|[0,*] Ab :stars Sternen',
    'width_cm' => 'Breite (cm)',
    'height_cm' => 'Höhe (cm)',
    'clear_all' => 'Alle Filter zurücksetzen',
    'show_results' => '{1} Filter anwenden (:count Produkt)|[0,*] Filter anwenden (:count Produkte)',
    'filter_button' => 'Filtern (:count)',
    'previous' => 'Vorherige Produkte anzeigen',
    'no_results' => 'Zu diesen Filtern wurden keine Produkte gefunden.',
    'loaded_more' => '{1} :count weiteres Produkt geladen.|[0,*] :count weitere Produkte geladen.',
    'price_chip' => ':min – :max',
    'range_error' => 'Bitte geben Sie ein Maß zwischen :min und :max cm ein.',
    'range' => ':from–:to von :total Produkten',
    'remove_last' => 'Letzten Filter entfernen: :label',
    'update_failed' => 'Die Liste konnte nicht aktualisiert werden. Prüfen Sie Ihre Verbindung und versuchen Sie es erneut.',
    'sort_button' => 'Sortieren',
    'view_grid' => 'Rasteransicht',
    'view_list' => 'Listenansicht',
    'columns_label' => 'Produkte pro Reihe',
    'columns_choice' => '{1} :count Produkt pro Reihe|[2,*] :count Produkte pro Reihe',
    'view_label' => 'Ansicht',
    'other_categories' => 'Weitere Kategorien',
];
