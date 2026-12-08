<?php

declare(strict_types=1);

return [
    'title' => 'Automations',
    'automation' => 'Automation',
    'kind' => 'Kind',
    'channels' => 'Channels',
    'status' => 'Status',
    'stats' => 'Last :days days (sent / skipped / failed)',
    'switch_on' => 'Switch on',
    'switch_off' => 'Switch off',
    'switched_on' => 'Automation switched on.',
    'switched_off' => 'Automation switched off; waiting steps were canceled.',
    'send_test' => 'Send test',
    'send_test_help' => 'The test email goes only to your own address and is not counted in the statistics.',
    'test_sent' => 'Test email sent to :address.',
    'language' => 'Language',
    'kinds' => [
        'transactional' => 'Transactional',
        'commercial' => 'Commercial',
        'internal' => 'Internal alert',
    ],
    'ch' => [
        'email' => 'Email',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'panel' => 'Panel',
    ],
    'name' => [
        'abandoned_cart' => 'Abandoned cart',
        'review_invite' => 'Review invitation',
        'back_in_stock' => 'Back in stock',
        'low_stock' => 'Low stock alert',
        'bank_transfer_reminder' => 'Bank transfer reminder',
    ],
    'back_in_stock_mismatch' => 'The automation is on, but the buttons are off in these places: :areas.',
    'areas' => [
        'product_slider' => 'product sliders',
        'product_card' => 'product card',
        'category' => 'category',
        'search' => 'search results',
    ],
];
