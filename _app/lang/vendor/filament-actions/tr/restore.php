<?php

declare(strict_types=1);

// Title case for the package's Turkish headings, labels and buttons.
// Only the changed keys are listed; every other text still comes from the package.
return [
    'single' => [
        'label' => 'Geri Yükle',
        'modal' => [
            'heading' => ':label Geri Yükle',
            'actions' => [
                'restore' => [
                    'label' => 'Geri Yükle',
                ],
            ],
        ],
    ],
    'multiple' => [
        'label' => 'Seçileni Geri Yükle',
        'modal' => [
            'heading' => ':label Seçileni Geri Yükle',
            'actions' => [
                'restore' => [
                    'label' => 'Geri Yükle',
                ],
            ],
        ],
    ],
];
