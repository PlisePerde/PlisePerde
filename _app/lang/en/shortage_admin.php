<?php

declare(strict_types=1);

return [
    'title' => 'Material shortages',
    'material' => 'Material',
    'order' => 'Order',
    'quantity' => 'Quantity',
    'expected' => 'Expected date',
    'lead_days' => 'Lead days',
    'status' => 'Status',
    'created' => 'Created',
    'allocate' => 'Cover from stock',
    'allocate_confirm' => 'This covers all open shortages of the material from stock in order, not only this row. Continue?',
    'cancel' => 'Cancel',
    'allocated' => 'Shortages covered: :count',
    'cancelled' => 'Shortage canceled.',
    'not_allowed' => 'Could not proceed: the shortage is no longer open.',
    'empty' => 'No open material shortages',
    'empty_description' => 'Order lines that stock cannot cover are listed here.',
    'statuses' => [
        'open' => 'Open',
        'covered' => 'Covered',
        'cancelled' => 'Canceled',
    ],
];
