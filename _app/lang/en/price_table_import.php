<?php

declare(strict_types=1);

return [
    'file' => 'Excel or CSV file',
    'file_hint' => 'List (width_mm, height_mm, amount) or grid (widths in the first row, heights in the first column). If a file is uploaded, the paste field below is not used.',
    'template' => 'Download template',
    'previous' => 'Amount in force',
    'change' => 'Change',
    'changes' => [
        'new' => 'New',
        'up' => 'Increase',
        'down' => 'Reduction',
        'same' => 'Same',
    ],
    'queued' => ':file has been queued. You will be notified when the draft is ready.',
    'imported' => 'A draft price table was created from :file.',
    'rejected_file' => ':file could not be imported.',
    'reading' => 'Reading the file. The preview appears here when it is ready.',
    'diff_summary' => 'Compared with the version in force: :changed cells change, :added are new, :removed are removed.',
    'problems' => [
        'missing_cell' => 'Missing cell: :width × :height mm',
        'descending_step' => 'Steps must be written in ascending order only',
        'does_not_cover' => 'The table does not cover the largest size of the published product',
        'unreadable_file' => 'The file could not be read; only .xlsx or .csv is accepted.',
        'failed' => 'The file could not be read in time. Upload a smaller file.',
        'too_many_rows' => 'The file has more rows than the allowed limit.',
    ],
];
