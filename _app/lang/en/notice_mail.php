<?php

declare(strict_types=1);

return [
    'payment_link' => [
        'subject' => 'Payment link for your order: :number',
        'body' => 'Your order :number is waiting for payment. You can pay safely by card using the link below. The link expires and is meant only for you, so please do not share it.',
        'button' => 'Complete Payment',
    ],
    'service_request_status' => [
        'subject' => 'Your service request: :status',
        'body' => 'Your service request is now: :status.',
        'button' => 'View My Request',
    ],
    'bounced' => ['title' => 'We cannot reach your email address', 'body' => 'Our emails came back undelivered. Update your address so that order messages reach you.', 'link' => 'Update my address'],
];
