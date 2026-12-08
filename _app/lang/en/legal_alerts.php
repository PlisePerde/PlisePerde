<?php

declare(strict_types=1);

return [
    'contract_not_filled' => [
        'title' => 'A contract could not be filled, orders are refused',
        'body' => ':detail',
    ],
    'copy_failed' => [
        'title' => 'A contract copy could not be produced',
        'body' => 'Order :order is valid, but the PDF copy of its contract could not be produced. Check the queue records and the PDF renderer.',
    ],
];
