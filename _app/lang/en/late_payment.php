<?php

declare(strict_types=1);

return [
    'alert' => [
        'succeeded' => 'The :amount payment received for order :order was refunded.',
        'unknown' => 'A refund of the :amount payment received for order :order has been started; the result is pending.',
        'failed' => 'The :amount payment received for order :order could not be refunded. A manual refund is needed.',
        'manual' => 'The :amount payment received for order :order cannot be refunded automatically. A manual refund is needed.',
    ],
    'cause' => [
        'order_closed' => 'The payment arrived after the order was canceled or its payment deadline had passed. The order status was not changed.',
        'already_paid' => 'The order had already been paid; this is a second charge. The order status was not changed.',
        'amount_mismatch' => 'The amount collected does not match the order total. The order is still awaiting payment.',
    ],
];
