<?php

declare(strict_types=1);

return [
    'errors' => [
        'points_incomplete' => 'Für eine Dreipunktmessung müssen alle drei Werte einer Seite eingetragen werden.',
        'points_disagree' => 'Die gemessene Breite muss der kleinste der drei Werte sein, die Höhe der größte.',
        'not_measurement_visit' => 'Maße können nur für einen Aufmaßtermin eingegeben werden.',
        'not_in_progress' => 'Der Termin muss begonnen haben, bevor Maße eingegeben werden können.',
        'size_missing' => 'Für jede Position sind Breite und Höhe erforderlich.',
        'unknown_line' => 'Diese Position ist keine Maßanfertigung dieser Bestellung.',
        'out_of_limits' => 'Das Maß des Teams liegt außerhalb der Maßgrenzen des Produkts und kann nicht gespeichert werden.',
        'cannot_reprice' => 'Der Preis dieser Position konnte nicht neu berechnet werden (Warenkorbquelle fehlt).',
        'production_started' => 'Die Fertigung dieser Position hat begonnen; das Maß kann nicht mehr geändert werden.',
        'stock_missing' => 'Das für das neue Maß benötigte Material ist nicht auf Lager.',
    ],
    'mail' => [
        'subject' => 'Die Maße Ihrer Bestellung :number wurden aktualisiert',
        'heading' => 'Ihre Maße wurden aktualisiert',
        'body' => 'Für Ihre Bestellung :number haben wir das von unserem Team vor Ort gemessene Maß verwendet. Die aktualisierten Maße finden Sie unten.',
        'up' => 'Der Gesamtbetrag Ihrer Bestellung hat sich um :amount erhöht. Unser Team meldet sich bei Ihnen wegen der Zahlung der Differenz.',
        'down' => 'Der Gesamtbetrag Ihrer Bestellung hat sich um :amount verringert. Unser Team meldet sich bei Ihnen wegen der Erstattung der Differenz.',
        'same' => 'Der Gesamtbetrag Ihrer Bestellung hat sich nicht geändert.',
    ],
    'task' => [
        'three_points' => 'Dreipunktmessung (optional)',
        'three_points_hint' => 'Sind alle drei Werte eingetragen, übernimmt die Breite den kleinsten und die Höhe den größten Wert.',
        'points' => ['wt' => 'Breite oben', 'wm' => 'Breite Mitte', 'wb' => 'Breite unten', 'hl' => 'Höhe links', 'hc' => 'Höhe Mitte', 'hr' => 'Höhe rechts'],
        'action' => 'Gemessene Maße eingeben',
        'customer_size' => 'Vom Kunden angegebenes Maß: :width × :height mm',
        'width' => 'Gemessene Breite',
        'height' => 'Gemessene Höhe',
    ],
];
