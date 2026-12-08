<?php

declare(strict_types=1);

return [
    'title' => 'Settings Transfer',
    'help_title' => 'Moving Settings to Another Installation',
    'help' => 'Settings are exported as a JSON file and imported on another installation. Encrypted values (keys, passwords) are never written to the file; they are entered by hand on the new installation. The file is checked before it is imported; if any value is invalid, no setting changes.',
    'import' => 'Import',
    'file' => 'Settings File Content',
    'file_hint' => 'Open the JSON file you downloaded in a text editor and paste its content here.',
    'export' => 'Export',
    'export_help' => 'Encrypted values are not written to the file.',
    'groups' => 'Settings Groups',
    'groups_hint' => 'When none is chosen, every group is exported.',
    'include_critical' => 'Include Critical Settings',
    'include_critical_hint' => 'The site address and the admin path are written to the file. Off by default so the address of another site is not brought into this installation.',
    'confirm_critical' => 'Also apply the keys that change the site address or admin path: :keys',
    'critical_unconfirmed' => 'The critical keys need a separate confirmation.',
    'check' => 'Check File',
    'apply' => 'Apply Changes',
    'apply_confirm' => 'All changes in the checked file are applied together. Continue?',
    'no_file' => 'Choose a settings file first.',
    'unreadable' => 'The file could not be read or does not match the settings format of this version.',
    'report' => '{0} No setting in the file changes (:ignored skipped, :invalid invalid).|{1} 1 setting will change (:ignored skipped, :invalid invalid).|[2,*] :count settings will change (:ignored skipped, :invalid invalid).',
    'applied' => '{1} 1 setting imported.|[2,*] :count settings imported.',
    'lists' => [
        'changes' => 'Settings That Will Change',
        'invalid' => 'Invalid Values (none is applied)',
        'ignored' => 'Skipped Settings',
        'secrets' => 'Encrypted Values to Enter by Hand',
        'missing_files' => 'Files Missing on This Installation',
    ],
];
