<?php

declare(strict_types=1);

return [
    'shipping_service' => 'Standaardverzending',
    'quick_filters' => 'Snelfilters',
    'params' => [
        'features' => 'kenmerk',
        'color' => 'kleur', 'light' => 'licht', 'mechanism' => 'mechanisme', 'fabric' => 'stof', 'mounting' => 'montage',
        'min' => 'min', 'max' => 'max', 'stock' => 'voorraad', 'sale' => 'aanbieding', 'rating' => 'beoordeling',
        'width' => 'breedte', 'height' => 'hoogte', 'sort' => 'sortering', 'page' => 'pagina',
    ],
    'sort_values' => [
        'recommended' => 'aanbevolen', 'best_selling' => 'bestverkocht', 'newest' => 'nieuw',
        'price_asc' => 'prijs-oplopend', 'price_desc' => 'prijs-aflopend', 'rating' => 'beoordeling',
    ],
    'light_values' => ['sheer' => 'transparant', 'semi_blackout' => 'halfverduisterend', 'blackout' => 'verduisterend'],
    'light_labels' => ['sheer' => 'Transparant', 'semi_blackout' => 'Halfverduisterend', 'blackout' => 'Verduisterend'],
    'groups' => [
        'features' => 'Kenmerken',
        'color' => 'Kleur', 'light' => 'Lichtdoorlatendheid', 'mechanism' => 'Bediening', 'fabric' => 'Stof', 'mounting' => 'Montagewijze',
        'price' => 'Prijs (:currency)', 'availability' => 'Voorraad en acties', 'rating' => 'Beoordeling', 'size' => 'Geschikt voor mijn afmetingen',
    ],
    'sorts' => [
        'recommended' => 'Aanbevolen', 'best_selling' => 'Bestverkocht', 'newest' => 'Nieuwste',
        'price_asc' => 'Prijs: oplopend', 'price_desc' => 'Prijs: aflopend', 'rating' => 'Beoordeling',
    ],
    'in_stock' => 'Alleen op voorraad',
    'on_sale' => 'Producten in de actie',
    'rating_from' => '{1} Vanaf :stars ster|[0,*] Vanaf :stars sterren',
    'width_cm' => 'Breedte (cm)',
    'height_cm' => 'Hoogte (cm)',
    'clear_all' => 'Alles wissen',
    'show_results' => '{1} Filters toepassen (:count product)|[0,*] Filters toepassen (:count producten)',
    'filter_button' => 'Filteren (:count)',
    'previous' => 'Vorige producten tonen',
    'no_results' => 'Er zijn geen producten die aan deze filters voldoen.',
    'loaded_more' => '{1} Er is :count extra product geladen.|[0,*] Er zijn :count extra producten geladen.',
    'price_chip' => ':min – :max',
    'range_error' => 'Voer een afmeting tussen :min en :max cm in.',
    'range' => ':from–:to van :total producten',
    'remove_last' => 'Laatste filter verwijderen: :label',
    'update_failed' => 'De lijst kon niet worden bijgewerkt. Controleer uw verbinding en probeer het opnieuw.',
    'sort_button' => 'Sorteren',
    'view_grid' => 'Rasterweergave',
    'view_list' => 'Lijstweergave',
    'columns_label' => 'Producten per rij',
    'columns_choice' => '{1} :count product per rij|[2,*] :count producten per rij',
    'view_label' => 'Weergave',
    'other_categories' => 'Andere categorieën',
];
