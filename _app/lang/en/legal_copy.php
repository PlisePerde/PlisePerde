<?php

declare(strict_types=1);

return [
    'pending_number' => 'Assigned when the order is confirmed',
    'public_note' => 'filled in when you place the order',
    'payment' => [
        'iyzico' => 'Card payment via iyzico',
        'paytr' => 'Card payment via PayTR',
        'bank_transfer' => 'Bank transfer',
        'cash_on_delivery' => 'Cash on delivery',
    ],
    'line' => [
        'quantity' => 'Quantity: :count',
        'unit_price' => 'Unit price (incl. taxes): :amount',
        'discount' => 'Discount: :amount',
        'total' => 'Line total (incl. taxes): :amount',
        'exempt' => 'Excluded from the right of withdrawal (made to measure)',
        'withdrawable' => 'Right of withdrawal applies',
    ],
    'services_included' => ':amount (included in the subtotal)',
    'notice' => [
        'exempt' => 'Line :lines: Because these goods are made to measure according to your requests and personal needs, the right of withdrawal does not apply. Your statutory rights in the event of defective goods, shipping damage, or an incorrect shipment remain unaffected.',
        'standard' => '{1} Line :lines: You have the right to withdraw within :days day of delivery without giving a reason.|[2,*] Line :lines: You have the right to withdraw within :days days of delivery without giving a reason.',
        'standard_no_days' => 'Line :lines: You have the right to withdraw within the statutory period after delivery without giving a reason.',
    ],
    'delivery' => [
        'within' => '{1} Delivery within :days day of the order date at the latest.|[2,*] Delivery within :days days of the order date at the latest.',
        'exceeds' => '{1} (This date is more than :days day after the order date; please take this into account before you pay.)|[2,*] (This date is more than :days days after the order date; please take this into account before you pay.)',
    ],
];
