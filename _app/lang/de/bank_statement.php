<?php

declare(strict_types=1);

return [
    'title' => 'Kontobewegungen', 'model' => 'Kontobewegung',
    'booked_on' => 'Buchungsdatum', 'amount' => 'Betrag', 'description' => 'Verwendungszweck', 'payer' => 'Absender', 'suggestion' => 'Vorgeschlagene Bestellung',
    'statuses' => ['open' => 'Offen', 'matched' => 'Zugeordnet', 'dismissed' => 'Beiseitegelegt'],
    'strengths' => ['reference_amount' => 'Bestellnummer und Betrag passen', 'reference' => 'Bestellnummer passt, Betrag weicht ab', 'amount' => 'nur der Betrag passt'],
    'import_help' => 'CSV- oder Excel-Export der Bank. Die Kopfzeile braucht diese Spalten: :required. Optionale Spalte: :optional. Ausgänge werden nicht übernommen.',
    'approve' => 'Freigeben', 'approve_help' => 'Die gewählte Überweisung wird mit Betrag und Datum dieser Bewegung freigegeben. Liegt der Betrag unter dem Bestellbetrag, wird nicht freigegeben; nutzen Sie dann die Überweisungsprüfung.',
    'dismiss' => 'Beiseitelegen', 'dismiss_help' => 'Die Bewegung wird keiner Bestellung zugeordnet und verlässt die offene Liste.',
    'approved' => 'Überweisung freigegeben', 'dismissed' => 'Bewegung beiseitegelegt', 'refused' => 'Nichts geändert: Der Eintrag wurde zwischenzeitlich geändert oder der Betrag reicht nicht.',
    'empty' => 'Keine offene Kontobewegung',
];
