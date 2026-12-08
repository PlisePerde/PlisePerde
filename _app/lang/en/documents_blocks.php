<?php

declare(strict_types=1);

return [
    'page' => 'Page :page / :pages',
    'commercial' => [
        'title' => ':value',
        'tax_office' => 'Tax office: :value',
        'tax_number' => 'Tax no.: :value',
        'mersis' => 'MERSIS: :value',
        'trade_registry' => 'Trade registry no.: :value',
        'chamber' => 'Chamber of commerce: :value',
        'kep' => 'Registered email (KEP): :value',
    ],
    'order' => [
        'date' => 'Order date',
        'status' => 'Order status',
        'payment' => 'Payment method',
        'installments' => 'Installments',
        'installment_count' => ':count installments',
        'single_payment' => 'Single payment',
        'note' => 'Order note',
    ],
    'customer' => [
        'title' => 'Customer',
        'phone' => 'Phone',
        'email' => 'Email',
        'address' => 'Delivery address',
        'province' => 'Delivery province',
    ],
    'line' => [
        'no' => 'Line',
        'unit_price_net' => 'Unit price (excl. VAT)',
        'unit_price_gross' => 'Unit price (incl. VAT)',
        'discount' => 'Discount',
        'total_net' => 'Line total (excl. VAT)',
        'total_gross' => 'Line total (incl. VAT)',
    ],
    'totals' => [
        'subtotal' => 'Subtotal (excl. VAT)',
        'discount' => 'Discount',
        'shipping' => 'Shipping',
        'tax_base' => 'VAT base',
        'vat' => 'VAT (:rate)',
        'total' => 'Grand total',
    ],
    'shipping' => [
        'title' => 'Shipping',
        'parcels' => 'Parcels',
        'weight' => 'Weight',
        'shipment' => 'Shipment no.',
    ],
    'production' => [
        'no_jobs' => 'This order has no production job yet; the sheet fills once payment is confirmed and the job is opened.',
        'nothing_to_pick' => 'The selected orders hold no reserved material; there is nothing to pick.',
        'reprint' => 'REPRINT',
        'job' => 'Production job',
        'lot' => 'Batch no.',
        'note' => 'Note',
        'open_job' => 'Scan to open the job',
        'barcode' => 'Line barcode',
    ],
    'delivery_receipt' => [
        'date' => 'Date',
    ],
    'warranty' => [
        'excluded_title' => 'Cases not covered by the warranty',
        'excluded' => 'The provisions of the sales contract and the warranty terms apply to cases the warranty does not cover.',
        'service' => 'Scan the QR code to open a service request.',
    ],
    'blocked_missing_locale' => 'The document could not be created because a text is missing in its language.',
    'installation' => [
        'title' => 'Installation Sheet',
        'kind' => 'Job Type',
        'scheduled' => 'Appointment Time',
        'address' => 'Address',
        'directions' => 'Directions',
        'signature' => 'Team Signature',
    ],
];
