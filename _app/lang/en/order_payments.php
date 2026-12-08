<?php

declare(strict_types=1);

return [
    'related' => [
        'title' => 'Related records',
        'none' => 'No related record.',
        'kind' => 'Type',
        'number' => 'Number',
        'invoice' => 'Invoice',
        'shipment' => 'Shipment',
        'production' => 'Production job',
        'appointment' => 'Appointment',
        'return' => 'Return request',
        'service' => 'Service request',
        'message' => 'Sent Message',
    ],
    'references' => [
        'action' => 'Provider references',
        'payment_id' => 'Provider payment ID',
        'conversation_key' => 'Conversation key',
        'status' => 'Attempt status',
        'at' => 'Time',
    ],
    'attempt_statuses' => [
        'pending' => 'Pending',
        'requires_action' => 'Waiting for the customer',
        'processing' => 'Processing',
        'succeeded' => 'Succeeded',
        'failed' => 'Failed',
        'unknown' => 'Result unknown',
        'cancelled' => 'Canceled',
        'expired' => 'Expired',
    ],
    'methods' => [
        'iyzico' => 'Card (iyzico)',
        'paytr' => 'Card (PayTR)',
        'bank_transfer' => 'Bank transfer',
        'cash_on_delivery' => 'Cash on delivery',
    ],
    'title' => 'Payments',
    'none' => 'No payment attempt.',
    'method' => 'Payment method',
    'due' => 'Payment due by',
    'transfer_notice' => 'Transfer notice',
];
