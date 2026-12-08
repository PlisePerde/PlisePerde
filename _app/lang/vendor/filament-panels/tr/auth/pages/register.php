<?php

declare(strict_types=1);

// Title case for the package's Turkish headings, labels and buttons.
// Only the changed keys are listed; every other text still comes from the package.
return [
    'heading' => 'Kayıt Ol',
    'form' => [
        'email' => [
            'label' => 'E-Posta Adresi',
        ],
        'actions' => [
            'register' => [
                'label' => 'Kayıt Ol',
            ],
        ],
        'password' => [
            'validation_attribute' => 'Şifre',
        ],
    ],
    'notifications' => [
        'throttled' => [
            'body' => 'Lütfen :minutes dakika sonra tekrar deneyin.',
        ],
    ],
];
