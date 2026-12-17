<?php

declare(strict_types=1);

return [
    'reply' => [
        'subject' => 'We Replied to Your Review',
        'heading' => 'We replied to your review',
        'action' => 'Open the Product Page',
        'footer' => 'You received this email because you reviewed a product on :brand.',
    ],
    'store_reply' => [
        'subject' => 'We Replied to Your Store Review',
        'heading' => 'We replied to your store review',
        'action' => 'Open Customer Reviews',
        'footer' => 'You received this email because you reviewed :brand.',
    ],
    'question' => [
        'subject' => 'Your Question Has Been Answered',
        'heading' => 'We answered your question',
        'action' => 'See the Answer on the Product Page',
        'footer' => 'You received this email because you asked a product question on :brand.',
    ],
    'site_question' => [
        'action' => 'Open the Page of Your Question',
        'footer' => 'You received this email because you asked a question on :brand.',
    ],
    'invite' => [
        'unsubscribe' => 'Stop Review Invitations',
    ],
    'optout' => [
        'question' => 'Do you want to stop receiving review invitations? Messages about your orders and appointments will still arrive.',
        'done' => 'We will not send you any more review invitations.',
    ],
];
