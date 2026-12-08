<?php

declare(strict_types=1);

return [
    'action' => 'Exporteren',
    'hint' => 'De nieuwste regels die bij de filters van de lijst passen (hooguit :max) worden als CSV-bestand gedownload. Het kan persoonsgegevens bevatten. Uw export wordt in het auditlog vastgelegd.',
    'columns' => ['id' => 'Regel', 'at' => 'Tijd', 'log' => 'Groep', 'event' => 'Gebeurtenis', 'description' => 'Omschrijving', 'actor' => 'Door', 'subject' => 'Record', 'changes' => 'Wijzigingen', 'properties' => 'Details'],
];
