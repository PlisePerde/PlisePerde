<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Confirm your personal data request',
        'heading' => 'Confirm your request',
        'body' => '{1} We received a request concerning your personal data. To confirm that the request is yours, click the button below within :hours hour. If you did not make this request, you can ignore this message.|[0,*] We received a request concerning your personal data. To confirm that the request is yours, click the button below within :hours hours. If you did not make this request, you can ignore this message.',
        'button' => 'Confirm My Request',
        'footer' => 'Sent on behalf of :brand.',
    ],
    'form' => [
        'title' => 'Personal Data Request',
        'intro' => 'Fill out this form to exercise your rights under the KVKK (Turkish Personal Data Protection Law). We will send a confirmation link to your email address to verify your identity.',
        'email' => 'Email address',
        'kind' => 'Request type',
        'kinds' => [
            'portability' => 'I want my data in a portable format',
            'recipients' => 'I want to know who my data has been shared with',
            'notify_recipients' => 'I want the recipients of my data to be told about the correction or erasure',
            'restriction' => 'I want the processing of my data to be restricted',
            'export' => 'I want a copy of my data',
            'erasure' => 'I want my data deleted',
            'rectification' => 'I want my data corrected',
            'objection' => 'I object to the processing of my data',
        ],
        'description' => 'Details (optional)',
        'submit' => 'Submit Request',
        'sent' => 'We received your request and sent a confirmation link to your email address. Your request will be processed once you click the link.',
        'too_many' => 'Too many attempts. Please try again shortly.',
    ],
    'verified' => [
        'title' => 'Request Confirmation',
        'ask' => 'Do you confirm that this email address is yours and that you made this request?',
        'button' => 'Yes, I Confirm',
        'ok' => 'You have confirmed your request. We will respond within the legally required period.',
        'bad' => 'This confirmation link is invalid or has expired. Please submit your request again.',
    ],
    'staff' => [
        'review_free_text' => '{1} The deleted account (:reference) has :count published review or question; check the text for personal data.|[2,*] The deleted account (:reference) has :count published reviews or questions; check the texts for personal data.',
        'due_soon' => 'Days left to respond to a personal data request: :days (deadline: :date).|Days left to respond to a personal data request: :days (deadline: :date).',
        'overdue' => 'The legal response deadline for a personal data request has passed (deadline: :date).',
    ],
];
