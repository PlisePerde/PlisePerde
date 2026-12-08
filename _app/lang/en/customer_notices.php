<?php

declare(strict_types=1);

return [
    'open' => 'View Details',
    'sample_reason' => 'The fabric delivery is late.',
    'footer' => ':brand · This message is about your request or order.',
    'cannot_fulfil' => [
        'subject' => 'We cannot perform your order, :number',
        'heading' => 'We cannot perform your order',
        'body' => 'We cannot perform order :number. Reason: :reason Your payments are refunded within :days days of this notice.',
    ],
    'privacy_request_rejected' => [
        'subject' => 'About your personal data request',
        'heading' => 'We could not complete your request',
        'body' => 'Because we could not verify that the request is yours, no data has been shared and nothing has been changed. Reason: :reason You can apply again and verify your identity.',
    ],
    'privacy_request_answered' => [
        'subject' => 'Your data request has been answered',
        'heading' => 'Your request has been concluded',
        'body' => 'Request number: :number. Our answer: :answer',
    ],
    'privacy_request_refused' => [
        'subject' => 'About your data request',
        'heading' => 'Your request has been refused',
        'body' => 'Request number: :number. Our reasoned answer: :answer',
    ],
    'erasure_waiting' => [
        'subject' => 'We received your deletion request',
        'heading' => 'Your account deletion is waiting',
        'body' => 'Your account cannot be deleted yet because an order, a return or service request, or a refund is still open. Your request is recorded; the account will be deleted once these are completed and we will let you know.',
    ],
];
