<?php

declare(strict_types=1);

return [
    'bulk_start' => 'Ausgewählte starten',
    'bulk_start_hint' => 'Jeder Auftrag startet nach den Regeln eines Einzelstarts; zugeschnitten wird die reservierte Menge. Aufträge mit abweichendem Zuschnitt einzeln starten. Höchstens :max Aufträge.',
    'bulk_finish' => 'Ausgewählte abschließen',
    'bulk_finish_hint' => 'Nur Aufträge in Fertigung werden abgeschlossen; jeder braucht weiterhin seine eigene Qualitätsprüfung. Höchstens :max Aufträge.',
    'too_many' => 'Wählen Sie höchstens :max Aufträge.',
    'not_allowed' => ':count Aufträge ohne Berechtigung wurden übersprungen.',
    'moved' => ':count Aufträge weitergesetzt.',
];
