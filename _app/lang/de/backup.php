<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'Datensicherung fehlgeschlagen: :type',
        'unhealthy' => 'Die Prüfung der Datensicherungen hat Probleme gefunden',
    ],
    'page' => [
        'title' => 'Datensicherungen',
        'type' => 'Art',
        'types' => [
            'db' => 'Datenbank',
            'files' => 'Dateien',
            'full' => 'Vollständig',
        ],
        'last_backup' => 'Letzte Sicherung',
        'age_hours' => 'Alter (Stunden)',
        'size' => 'Größe',
        'destination' => 'Ziel',
        'status' => 'Status',
        'healthy' => 'In Ordnung',
        'problem' => 'Problem',
        'none' => 'Keine Sicherung',
        'issues' => 'Probleme',
        'warnings' => 'Warnungen',
        'run' => 'Jetzt sichern: :type',
        'confirm' => 'Diese Sicherung wird in die Warteschlange gestellt. Fortfahren?',
        'started' => 'Die Sicherung wurde in die Warteschlange gestellt.',
        'password_missing' => 'Das Passwort für das Sicherungsarchiv ist nicht gesetzt, unverschlüsselte Sicherungen werden abgelehnt. Legen Sie zuerst unter Einstellungen > Sicherung ein Passwort fest.',
        'help' => 'Archive sind verschlüsselt und lassen sich nicht über das Panel herunterladen; die Wiederherstellung erfolgt über die Kommandozeile.',
    ],
    'health' => [
        'offsite_missing' => 'Nur das lokale Ziel ist eingerichtet; ein externes Ziel ist erforderlich.',
        'restore_stale' => 'Keine erfolgreiche Wiederherstellungsprobe in den letzten :days Tagen.',
        'drive_off' => 'Die Google-Drive-Kopie ist ausgeschaltet (Einstellungen > Sicherung).',
        'drive_unconfigured' => 'Die Google-Drive-Kopie ist nicht eingerichtet: Tragen Sie unter Einstellungen > Sicherung die Ordner-ID und den Kontoschlüssel ein.',
        'drive_last_upload' => 'letzter Upload :at',
        'drive_no_upload' => 'noch kein Upload',
        'stale' => 'das neueste Archiv ist :hours Std. alt (Grenze :limit Std.)',
        'size' => 'das neueste Archiv weicht um :deviation % vom jüngsten Durchschnitt ab',
        'quota' => 'die Archive belegen :percent % des Kontingents',
    ],
];
