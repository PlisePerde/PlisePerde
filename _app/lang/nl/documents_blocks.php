<?php

declare(strict_types=1);

return [
    'page' => 'Pagina :page / :pages',
    'commercial' => [
        'title' => ':value',
        'tax_office' => 'Belastingkantoor: :value',
        'tax_number' => 'Belastingnummer: :value',
        'mersis' => 'MERSIS: :value',
        'trade_registry' => 'Handelsregisternummer: :value',
        'chamber' => 'Beroepskamer: :value',
        'kep' => 'Geregistreerde e-mail (KEP): :value',
    ],
    'order' => [
        'date' => 'Besteldatum',
        'status' => 'Bestelstatus',
        'payment' => 'Betaalmethode',
        'installments' => 'Termijnen',
        'installment_count' => ':count termijnen',
        'single_payment' => 'Eenmalige betaling',
        'note' => 'Opmerking bij de bestelling',
    ],
    'customer' => [
        'title' => 'Klant',
        'phone' => 'Telefoon',
        'email' => 'E-mail',
        'address' => 'Afleveradres',
        'province' => 'Afleverprovincie',
    ],
    'line' => [
        'no' => 'Regel',
        'unit_price_net' => 'Stukprijs (excl. btw)',
        'unit_price_gross' => 'Stukprijs (incl. btw)',
        'discount' => 'Korting',
        'total_net' => 'Regeltotaal (excl. btw)',
        'total_gross' => 'Regeltotaal (incl. btw)',
    ],
    'totals' => [
        'subtotal' => 'Subtotaal (excl. btw)',
        'discount' => 'Korting',
        'shipping' => 'Verzending',
        'tax_base' => 'Btw-grondslag',
        'vat' => 'Btw (:rate)',
        'total' => 'Eindtotaal',
    ],
    'shipping' => [
        'title' => 'Verzending',
        'parcels' => 'Aantal pakketten',
        'weight' => 'Gewicht',
        'shipment' => 'Zendingnummer',
    ],
    'production' => [
        'no_jobs' => 'Deze bestelling heeft nog geen productieopdracht; het blad wordt gevuld zodra de betaling is bevestigd en de opdracht is aangemaakt.',
        'nothing_to_pick' => 'De geselecteerde bestellingen hebben geen gereserveerd materiaal; er valt niets te verzamelen.',
        'reprint' => 'HERDRUK',
        'job' => 'Productieorder',
        'lot' => 'Batchnummer',
        'note' => 'Opmerking',
        'open_job' => 'Scan om de klus te openen',
        'barcode' => 'Regelbarcode',
    ],
    'delivery_receipt' => [
        'date' => 'Datum',
    ],
    'warranty' => [
        'excluded_title' => 'Gevallen die niet onder de garantie vallen',
        'excluded' => 'Voor gevallen die niet onder de garantie vallen, gelden de bepalingen van de koopovereenkomst en de garantievoorwaarden.',
        'service' => 'Scan de QR-code om een serviceverzoek in te dienen.',
    ],
    'blocked_missing_locale' => 'Het document kon niet worden gemaakt omdat een tekst in deze taal ontbreekt.',
    'installation' => [
        'title' => 'Montagebon',
        'kind' => 'Type opdracht',
        'scheduled' => 'Afspraaktijd',
        'address' => 'Adres',
        'directions' => 'Routebeschrijving',
        'signature' => 'Handtekening team',
    ],
];
