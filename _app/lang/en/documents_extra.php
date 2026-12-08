<?php

declare(strict_types=1);

return [
    'sku' => 'SKU',
    'delivery_note' => [
        'title' => 'Delivery note',
        'shipment' => 'Shipment no.',
        'tracking' => 'Tracking no.',
        'tracking_pending' => 'Not assigned yet',
        'date' => 'Ship date',
        'address' => 'Delivery address',
        'address_hidden' => 'The delivery address is not shown in this version.',
        'delivered_by' => 'Delivered by',
        'received_by' => 'Received by',
        'name_signature' => 'Full name, date, and signature',
        'legal_note' => 'This document does not replace an invoice or an electronic waybill (e-irsaliye).',
    ],
    'barcode_labels' => [
        'title' => 'Barcode label',
    ],
    'actions' => [
        'delivery_note' => 'Download delivery note',
        'order_labels' => 'Download order labels',
        'not_found' => 'No matching record was found.',
    ],
];
