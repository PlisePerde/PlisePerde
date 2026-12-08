<?php

declare(strict_types=1);

return [
    'title' => 'Einstellungstransfer',
    'help_title' => 'Einstellungen in eine andere Installation übertragen',
    'help' => 'Einstellungen werden als JSON-Datei exportiert und in einer anderen Installation importiert. Verschlüsselte Werte (Schlüssel, Passwörter) werden nie in die Datei geschrieben; sie werden in der neuen Installation von Hand eingetragen. Die Datei wird vor dem Import geprüft; ist ein Wert ungültig, ändert sich keine Einstellung.',
    'import' => 'Importieren',
    'file' => 'Inhalt der Einstellungsdatei',
    'file_hint' => 'Öffnen Sie die heruntergeladene JSON-Datei in einem Texteditor und fügen Sie ihren Inhalt hier ein.',
    'export' => 'Exportieren',
    'export_help' => 'Verschlüsselte Werte werden nicht in die Datei geschrieben.',
    'groups' => 'Einstellungsgruppen',
    'groups_hint' => 'Ist keine gewählt, werden alle Gruppen exportiert.',
    'include_critical' => 'Kritische Einstellungen einschließen',
    'include_critical_hint' => 'Die Website-Adresse und der Admin-Pfad werden in die Datei geschrieben. Standardmäßig aus, damit die Adresse einer anderen Website nicht in diese Installation gelangt.',
    'confirm_critical' => 'Auch die Schlüssel anwenden, die die Website-Adresse oder den Admin-Pfad ändern: :keys',
    'critical_unconfirmed' => 'Für die kritischen Schlüssel ist eine gesonderte Bestätigung erforderlich.',
    'check' => 'Datei prüfen',
    'apply' => 'Änderungen anwenden',
    'apply_confirm' => 'Alle Änderungen der geprüften Datei werden gemeinsam angewendet. Fortfahren?',
    'no_file' => 'Wählen Sie zuerst eine Einstellungsdatei aus.',
    'unreadable' => 'Die Datei konnte nicht gelesen werden oder entspricht nicht dem Einstellungsformat dieser Version.',
    'report' => '{0} Keine Einstellung der Datei ändert sich (:ignored übersprungen, :invalid ungültig).|{1} 1 Einstellung wird geändert (:ignored übersprungen, :invalid ungültig).|[2,*] :count Einstellungen werden geändert (:ignored übersprungen, :invalid ungültig).',
    'applied' => '{1} 1 Einstellung importiert.|[2,*] :count Einstellungen importiert.',
    'lists' => [
        'changes' => 'Einstellungen, die sich ändern',
        'invalid' => 'Ungültige Werte (keiner wird angewendet)',
        'ignored' => 'Übersprungene Einstellungen',
        'secrets' => 'Von Hand einzutragende verschlüsselte Werte',
        'missing_files' => 'In dieser Installation fehlende Dateien',
    ],
];
