<?php

declare(strict_types=1);

// Notifications of the store app (spec 092): a title and one line per message; the sender fills in :number and the other values.
return [
    'order_received' => ['title' => 'Order received', 'body' => 'Your order :number has been received.'],
    'order_shipped' => ['title' => 'Your order is on its way', 'body' => 'Your order :number has been shipped.'],
    'order_cancelled' => ['title' => 'Order cancelled', 'body' => 'Your order :number has been cancelled.'],
    'order_in_production' => ['title' => 'Your order is in production', 'body' => 'Your order :number is now in production.'],
    'bank_transfer_instructions' => ['title' => 'Waiting for your transfer', 'body' => 'We are waiting for a bank transfer of :amount for order :number. Details are in your order.'],
    'bank_transfer_expired' => ['title' => 'Payment time ran out', 'body' => 'Order :number was cancelled because the payment time ran out.'],
    'payment_failed' => ['title' => 'Payment failed', 'body' => 'The payment for order :number could not be taken. You can try again.'],
    'delivery_date_changed' => ['title' => 'Delivery date updated', 'body' => 'The delivery date of order :number is now :date.'],
    'return_status' => ['title' => 'Your return request', 'body' => 'Return request for order :number: :status.'],
];
