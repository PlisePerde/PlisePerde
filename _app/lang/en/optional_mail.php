<?php

declare(strict_types=1);

// Optional customer mails: installation completed (CK-028), packed, partial shipment, newsletter welcome.
return [
    'installation' => [
        'subject' => 'Your installation is complete',
        'heading' => 'Your installation is complete',
        'body' => 'Our installation team has finished the job. The delivery receipt follows in a separate e-mail; if you have any questions, simply reply to this message.',
        'satisfaction' => 'If you share your experience with us, you help us improve our service.',
        'action' => 'Share Your Feedback',
        'footer' => ':brand · This is a notice about your completed installation visit.',
    ],
    'packed' => [
        'subject' => 'Your order is ready: :number',
        'heading' => 'Your order has been packed',
        'body' => 'Your order (:number) has been packed and is ready to ship. We will let you know again, with tracking details, once it is handed to the carrier.',
    ],
    'partial' => [
        'subject' => 'Part of your order is on its way: :number',
        'heading' => 'Part of your order has shipped',
        'body' => 'Part of your order (:number) has been handed to the carrier with tracking number :tracking. The remaining items ship separately; we will let you know about each shipment.',
    ],
    'newsletter_welcome' => [
        'subject' => 'Welcome to our newsletter',
        'heading' => 'Welcome to our newsletter',
        'body' => 'Thank you for subscribing. You will hear about new products and offers. You can unsubscribe at any time.',
        'unsubscribe' => 'Unsubscribe',
        'footer' => ':brand · You are receiving this commercial message with your consent.',
    ],
];
