<?php

declare(strict_types=1);

return [
    'title' => [
        'received' => 'Order Received',
        'payment_incomplete' => 'Payment Not Completed',
        'awaiting_payment' => 'Order Received',
        'awaiting_cod' => 'Order Received',
        'preparing' => 'Your Order Is Being Prepared',
        'shipped' => 'Your Order Is on Its Way',
        'delivered' => 'Your Order Was Delivered',
        'expired' => 'Order Expired',
        'cancelled' => 'Order Canceled',
    ],
    'lead' => [
        'awaiting_cod' => 'We will confirm your order within :hours hours; after that it is prepared and you pay on delivery. You do not need to pay now. The confirmation also arrives by e-mail.',
        'payment_incomplete' => 'Your card payment was not completed, so the order is not confirmed yet. Use the button below to try again.',
        'expired' => 'No payment arrived in time, so the order was canceled automatically. You can order again with the same sizes.',
    ],
    'reason' => [
        'cod_refused' => 'The cash on delivery parcel was not accepted.',
        'customer_cancelled' => 'The order was canceled at your request.',
        'customer_request_approved' => 'Your cancellation request was approved.',
        'consent_withdrawn' => 'The order was canceled because a required consent was withdrawn.',
        'stock_issue' => 'The order was canceled because an item is not available.',
        'other' => 'Our team canceled the order. Please contact us for details.',
    ],
    'retry' => 'Try Another Card',
    'bank' => 'Ask About Bank Transfer on WhatsApp',
    'whatsapp' => 'Message Us on WhatsApp',
    'link_expired' => 'This order link has expired. Ask for a new one with your order number and email address.',
    'packages' => 'In this parcel',
];
