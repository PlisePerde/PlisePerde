<?php

declare(strict_types=1);

return [
    'action' => 'Export',
    'hint' => 'The newest entries that match the filters of the list (at most :max) are downloaded as a CSV file. It may hold personal data. Your export is written to the audit log.',
    'columns' => ['id' => 'Entry', 'at' => 'Time', 'log' => 'Group', 'event' => 'Event', 'description' => 'Description', 'actor' => 'Actor', 'subject' => 'Record', 'changes' => 'Changes', 'properties' => 'Details'],
];
