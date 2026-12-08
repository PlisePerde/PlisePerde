<?php

declare(strict_types=1);

return [
    'password' => 'Your password',
    'password_help' => 'This export carries personal or sensitive data; enter your password to continue.',
    'ready' => 'Export ready: :file. Download it from the accounting export page.',
    'failed' => 'The export could not be built: :file. Please try again with a shorter date range.',
    'queued' => 'The range is long, so the file is built in the background; you will be notified when it is ready.',
    'ready_files' => 'Ready files',
    'download_file' => 'Download',
    'expires' => 'Available until',
    'refund_excess' => 'Refund unused balance to card',
    'excess_refunded' => 'The unused credit was refunded to the card.',
    'sheet_headers' => [
        'bulk_price' => [
            'target_type' => 'Target Type',
            'target_id' => 'Target No',
            'product' => 'Product',
            'item' => 'Item',
            'current_price' => 'Current Price',
            'new_price' => 'New Price',
        ],
        'materials' => [
            'code' => 'Material Code',
            'name' => 'Material Name',
            'kind' => 'Type',
            'unit' => 'Unit',
            'waste_percent' => 'Waste Percentage',
        ],
    ],
];
