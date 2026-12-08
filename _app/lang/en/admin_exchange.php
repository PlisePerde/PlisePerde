<?php

declare(strict_types=1);

return [
    'action' => 'Create exchange order',
    'created' => 'Exchange order created. Difference the customer pays: :payable. Unused return credit: :excess.',
    'excess_pending_column' => 'Open exchange credit',
    'excess_pending_filter' => 'Only exchanges with unpaid credit',
    'lines' => 'Order lines',
    'add_line' => 'Add a line',
    'variant' => 'Fabric/variant',
    'width' => 'Width (cm)',
    'height' => 'Height (cm)',
    'options' => 'Options',
    'payment_method' => 'Payment method',
    'methods' => [
        'bank_transfer' => 'Bank transfer',
        'cash_on_delivery' => 'Cash on delivery',
    ],
];
