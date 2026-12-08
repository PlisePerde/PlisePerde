<?php

declare(strict_types=1);

return [
    'action' => 'Exportieren',
    'hint' => 'Die neuesten Einträge, die zu den Filtern der Liste passen (höchstens :max), werden als CSV-Datei heruntergeladen. Sie kann personenbezogene Daten enthalten. Ihr Export wird protokolliert.',
    'columns' => ['id' => 'Eintrag', 'at' => 'Zeit', 'log' => 'Gruppe', 'event' => 'Ereignis', 'description' => 'Beschreibung', 'actor' => 'Ausgeführt von', 'subject' => 'Datensatz', 'changes' => 'Änderungen', 'properties' => 'Details'],
];
