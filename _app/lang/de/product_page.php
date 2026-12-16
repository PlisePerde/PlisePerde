<?php

declare(strict_types=1);

return [
    'badge' => ['made_to_measure' => 'Maßanfertigung', 'made_to_measure_hint' => 'Nach dem Maß Ihres Fensters gefertigt; bei Maßanfertigungen besteht kein Widerrufsrecht.', 'new' => 'Neu'],
    'sku' => 'Artikelnummer',
    'tabs' => [
        'label' => 'Produktinformationen',
        'description' => 'Beschreibung',
        'specs' => 'Eigenschaften',
        'description_heading' => ':name im Überblick',
        'specs_heading' => 'Technische Daten: :name',
        'reviews' => 'Bewertungen',
        'questions' => 'Fragen',
    ],
    'shell' => [
        'open_menu' => 'Menü öffnen',
        'menu' => 'Menü',
        'whatsapp' => 'Per WhatsApp schreiben',
    ],
    'warranty' => [
        'title' => 'Garantie',
        'months' => '{1} :count Monat|[2,*] :count Monate',
        'unit' => '{1} Monat|[2,*] Monate',
        'components' => ['motor' => 'Motor', 'mechanism' => 'Mechanik', 'fabric' => 'Stoff', 'profile' => 'Profil'],
    ],
    // The short names the page prints for two of the facts; the long names above stay in the mirrors and the panel.
    'facts_short' => [
        'hs_code' => 'HS',
        'gtin' => 'GTIN',
        'mpn' => 'MPN',
    ],
    'facts' => [
        'origin' => 'Herkunft',
        'material' => 'Material',
        'availability' => 'Bestand',
        'warranty' => 'Garantie',
        'weight' => 'Paketgewicht',
        'package' => 'Paketmaße',
        'hs_code' => 'Zolltarifnummer (HS)',
        'tags' => 'Schlagwörter',
        'at_size' => '(bei :size)',
        'gtin' => 'Barcode-Nummer (GTIN/EAN)',
        'mpn' => 'Herstellernummer (MPN)',
        'in_stock' => 'Auf Lager',
        'low_stock' => 'Nur noch wenig auf Lager',
        'out_of_stock' => 'Nicht auf Lager',
        'rating' => ':average (:count Bewertungen)',
        'rating_count' => '(:count Bewertungen)',
        'rating_photos' => 'Bewertungen mit Fotos vorhanden',
        'rating_label' => 'Kundenbewertung',
    ],
    'dispatch' => [
        'text' => 'Bestellen Sie heute, übergeben wir die Ware am :date an den Versanddienst.',
        'load' => 'Produktionsauslastung: :state',
        'states' => ['low' => 'Niedrig', 'busy' => 'Hoch', 'overloaded' => 'Sehr hoch; Verzögerungen sind möglich'],
    ],
];
