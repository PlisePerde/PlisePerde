<?php

declare(strict_types=1);

// Title case for the package's Turkish headings, labels and buttons.
// Only the changed keys are listed; every other text still comes from the package.
return [
    'heading' => 'Giriş Yap',
    'form' => [
        'email' => [
            'label' => 'E-Posta Adresi',
        ],
        'remember' => [
            'label' => 'Beni Hatırla',
        ],
        'actions' => [
            'authenticate' => [
                'label' => 'Giriş Yap',
            ],
        ],
    ],
    'multi_factor' => [
        'heading' => 'Kimliğinizi Doğrulayın',
        'form' => [
            'actions' => [
                'authenticate' => [
                    'label' => 'Girişi Doğrula',
                ],
            ],
        ],
    ],
    'notifications' => [
        'throttled' => [
            'body' => 'Lütfen :minutes dakika sonra tekrar deneyin.',
        ],
    ],
];
