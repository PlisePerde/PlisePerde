<?php

declare(strict_types=1);

return [
    'greeting' => 'Hello,',
    'view_order' => 'View Order',
    'payment_failed' => [
        'subject' => 'We could not take the payment for order :number',
        'body' => 'The payment we checked for order :number was not completed and nothing was charged to your card. You can try again from the order page.',
    ],
    'cash_on_delivery' => [
        'subject' => 'We received your order :number; cash on delivery awaits confirmation',
        'body' => 'We received your order :number. Our team confirms it within :hours hours; after that it is prepared and you pay on delivery. You do not need to pay anything now. You can follow the progress on the order page.',
    ],
    'transfer_rejected' => [
        'subject' => 'We could not confirm the bank transfer for order :number',
        'body' => 'We could not confirm the payment you sent for order :number. You can upload a new receipt on the order page.',
        'short_body' => 'The amount received for order :number is :amount short. Send the missing amount to the same account and upload the receipt on the order page.',
    ],
    'delivery_date' => [
        'subject' => 'The delivery date of order :number has changed',
        'body' => 'The latest delivery date of order :number is now :new instead of :old.',
        'reason' => 'Reason: :reason',
    ],
];
