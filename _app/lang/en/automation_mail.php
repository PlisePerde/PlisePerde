<?php

declare(strict_types=1);

return [
    'bank_transfer_reminder' => [
        'subject' => 'We are waiting for your bank transfer, :number',
        'heading' => 'We are waiting for your bank transfer',
        'body' => 'We have not yet received your bank transfer for order :number. To keep your order reserved, please pay by the payment deadline.',
        'note' => 'If you have already paid, please disregard this message; your order will go into production as soon as the payment reaches our account.',
    ],
    'payment_confirmed' => [
        'subject' => 'Your payment is confirmed, :number',
        'heading' => 'Your payment is confirmed',
        'body' => 'Your payment of :amount for order :number is confirmed. Your order is now in line to be prepared.',
    ],
];
