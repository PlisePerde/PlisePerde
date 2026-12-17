<?php

declare(strict_types=1);

// The fabric sample page.
return [
    'title' => 'Stoffmuster',
    'intro' => 'Farbe und Struktur im eigenen Licht ansehen.',
    'cta' => 'Muster bestellen',
    'free' => 'Muster sind kostenlos.',
    'fee' => 'Mustergebühr: :amount',
    'colour' => 'Farbe',
    'search' => 'Stoff suchen',
    'all' => 'Alle',
    'no_match' => 'Kein Stoff passt zu diesen Filtern.',
    'empty' => 'Zurzeit werden keine Muster versendet.',
    'to_cart' => 'Zum Warenkorb',
    'too_many' => 'Zu viele Anfragen. Bitte gleich noch einmal versuchen.',
    'max' => 'Bis zu :count Muster pro Bestellung',
    'in_cart' => 'Im Warenkorb',
    'chosen' => '{1} 1 von :max Mustern ausgewählt|[2,*] :count von :max Mustern ausgewählt',
    'chosen_open' => '{1} 1 Muster ausgewählt|[2,*] :count Muster ausgewählt',
    'limit_reached' => 'Musterlimit erreicht.',
    'locked' => 'Limit erreicht',
    'clear' => 'Filter zurücksetzen',
    'tray' => 'Ausgewählte Muster',
    'series' => 'Serie',
    'set_count' => '{1} 1 Stoff|[2,*] :count Stoffe',
    'picker_label' => 'Stoffe auswählen',
    'picker_status' => 'Ausgewählt: :chosen · Noch möglich: :left',
    'picker_none' => 'Wählen Sie mindestens einen Stoff, um ihn in den Warenkorb zu legen.',
    'picker_added' => '{1} 1 Muster in den Warenkorb gelegt.|[2,*] :count Muster in den Warenkorb gelegt.',
    // Structured data of a sample set (ADR-0834).
    'schema' => [
        'unit' => 'Muster',
        'free' => 'Kostenlos',
        'fabric_count' => 'Stoffe im Set',
        'max_per_order' => 'Höchstzahl an Mustern pro Bestellung',
        'fee' => 'Musterpreis',
        'shipping' => 'Musterversand',
    ],
];
