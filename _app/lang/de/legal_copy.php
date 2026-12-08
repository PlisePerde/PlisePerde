<?php

declare(strict_types=1);

return [
    'pending_number' => 'Wird mit der Bestätigung der Bestellung vergeben',
    'public_note' => 'wird bei der Bestellung ausgefüllt',
    'payment' => [
        'iyzico' => 'Kartenzahlung über iyzico',
        'paytr' => 'Kartenzahlung über PayTR',
        'bank_transfer' => 'Überweisung',
        'cash_on_delivery' => 'Nachnahme',
    ],
    'line' => [
        'quantity' => 'Menge: :count',
        'unit_price' => 'Stückpreis (inkl. Steuern): :amount',
        'discount' => 'Rabatt: :amount',
        'total' => 'Positionssumme (inkl. Steuern): :amount',
        'exempt' => 'Vom Widerrufsrecht ausgenommen (Maßanfertigung)',
        'withdrawable' => 'Widerrufsrecht besteht',
    ],
    'services_included' => ':amount (in der Zwischensumme enthalten)',
    'notice' => [
        'exempt' => 'Position :lines: Diese Ware wird nach Ihren Vorgaben angefertigt und ist auf Ihre persönlichen Bedürfnisse zugeschnitten; daher besteht kein Widerrufsrecht. Ihre gesetzlichen Rechte bei Mängeln, Transportschäden und Falschlieferung bleiben unberührt.',
        'standard' => '{1} Position :lines: Sie können Ihre Bestellung innerhalb von :days Tag ab Lieferung ohne Angabe von Gründen widerrufen.|[2,*] Position :lines: Sie können Ihre Bestellung innerhalb von :days Tagen ab Lieferung ohne Angabe von Gründen widerrufen.',
        'standard_no_days' => 'Position :lines: Sie können Ihre Bestellung innerhalb der gesetzlichen Frist ab Lieferung ohne Angabe von Gründen widerrufen.',
    ],
    'delivery' => [
        'within' => '{1} Lieferung spätestens innerhalb von :days Tag ab dem Bestelldatum.|[2,*] Lieferung spätestens innerhalb von :days Tagen ab dem Bestelldatum.',
        'exceeds' => '{1} (Dieses Datum liegt mehr als :days Tag nach dem Bestelldatum; bitte berücksichtigen Sie diese Frist, bevor Sie bezahlen.)|[2,*] (Dieses Datum liegt mehr als :days Tage nach dem Bestelldatum; bitte berücksichtigen Sie diese Frist, bevor Sie bezahlen.)',
    ],
];
