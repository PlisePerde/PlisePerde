<?php

declare(strict_types=1);

return [
    'file' => 'Excel- oder CSV-Datei',
    'file_hint' => 'Liste (Breite_mm, Höhe_mm, Betrag) oder Raster (Breiten in der ersten Zeile, Höhen in der ersten Spalte). Wird eine Datei hochgeladen, wird das Einfügefeld unten nicht verwendet.',
    'template' => 'Vorlage herunterladen',
    'previous' => 'Gültiger Betrag',
    'change' => 'Änderung',
    'changes' => [
        'new' => 'Neu',
        'up' => 'Erhöhung',
        'down' => 'Senkung',
        'same' => 'Unverändert',
    ],
    'queued' => ':file wurde in die Warteschlange gestellt. Sie werden benachrichtigt, sobald der Entwurf fertig ist.',
    'imported' => 'Aus :file wurde ein Entwurf der Preistabelle erstellt.',
    'rejected_file' => ':file konnte nicht importiert werden.',
    'reading' => 'Die Datei wird gelesen. Die Vorschau erscheint hier, sobald sie fertig ist.',
    'diff_summary' => 'Im Vergleich zur gültigen Version: :changed Zellen ändern sich, :added sind neu, :removed entfallen.',
    'problems' => [
        'missing_cell' => 'Fehlende Zelle: :width × :height mm',
        'descending_step' => 'Die Stufen müssen ausschließlich aufsteigend eingetragen werden',
        'does_not_cover' => 'Die Tabelle deckt das größte Maß des veröffentlichten Produkts nicht ab',
        'unreadable_file' => 'Die Datei konnte nicht gelesen werden; nur .xlsx oder .csv ist erlaubt.',
        'failed' => 'Die Datei konnte nicht rechtzeitig gelesen werden. Laden Sie eine kleinere Datei hoch.',
        'too_many_rows' => 'Die Datei enthält mehr Zeilen als erlaubt.',
    ],
];
