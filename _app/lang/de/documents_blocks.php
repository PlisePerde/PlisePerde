<?php

declare(strict_types=1);

return [
    'page' => 'Seite :page / :pages',
    'commercial' => [
        'title' => ':value',
        'tax_office' => 'Finanzamt: :value',
        'tax_number' => 'Steuernummer: :value',
        'mersis' => 'MERSIS: :value',
        'trade_registry' => 'Handelsregister-Nr.: :value',
        'chamber' => 'Berufskammer: :value',
        'kep' => 'Registrierte E-Mail (KEP): :value',
    ],
    'order' => [
        'date' => 'Bestelldatum',
        'status' => 'Bestellstatus',
        'payment' => 'Zahlungsart',
        'installments' => 'Raten',
        'installment_count' => ':count Raten',
        'single_payment' => 'Einmalzahlung',
        'note' => 'Bestellnotiz',
    ],
    'customer' => [
        'title' => 'Kunde',
        'phone' => 'Telefon',
        'email' => 'E-Mail',
        'address' => 'Lieferadresse',
        'province' => 'Lieferregion',
    ],
    'line' => [
        'no' => 'Position',
        'unit_price_net' => 'Einzelpreis (netto)',
        'unit_price_gross' => 'Einzelpreis (brutto)',
        'discount' => 'Rabatt',
        'total_net' => 'Positionssumme (netto)',
        'total_gross' => 'Positionssumme (brutto)',
    ],
    'totals' => [
        'subtotal' => 'Zwischensumme (netto)',
        'discount' => 'Rabatt',
        'shipping' => 'Versand',
        'tax_base' => 'Nettobetrag (MwSt.-Basis)',
        'vat' => 'MwSt. (:rate)',
        'total' => 'Gesamtbetrag',
    ],
    'shipping' => [
        'title' => 'Versand',
        'parcels' => 'Anzahl Pakete',
        'weight' => 'Gewicht',
        'shipment' => 'Sendungsnummer',
    ],
    'production' => [
        'no_jobs' => 'Für diese Bestellung gibt es noch keinen Fertigungsauftrag; das Blatt füllt sich, sobald die Zahlung bestätigt und der Auftrag angelegt ist.',
        'nothing_to_pick' => 'Die ausgewählten Bestellungen haben kein reserviertes Material; es gibt nichts zu kommissionieren.',
        'reprint' => 'NACHDRUCK',
        'job' => 'Fertigungsauftrag',
        'lot' => 'Chargennummer',
        'note' => 'Notiz',
        'open_job' => 'Zum Öffnen des Auftrags scannen',
        'barcode' => 'Positionsbarcode',
    ],
    'delivery_receipt' => [
        'date' => 'Datum',
    ],
    'warranty' => [
        'excluded_title' => 'Nicht von der Garantie abgedeckte Fälle',
        'excluded' => 'Für Fälle, die die Garantie nicht abdeckt, gelten die Bestimmungen des Kaufvertrags und der Garantiebedingungen.',
        'service' => 'Scannen Sie den QR-Code, um eine Serviceanfrage zu stellen.',
    ],
    'blocked_missing_locale' => 'Das Dokument konnte nicht erstellt werden, weil ein Text in seiner Sprache fehlt.',
    'installation' => [
        'title' => 'Montageauftrag',
        'kind' => 'Auftragsart',
        'scheduled' => 'Termin',
        'address' => 'Adresse',
        'directions' => 'Wegbeschreibung',
        'signature' => 'Unterschrift des Teams',
    ],
];
