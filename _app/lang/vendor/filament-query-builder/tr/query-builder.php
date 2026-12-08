<?php

declare(strict_types=1);

// Title case for the package's Turkish headings, labels and buttons.
// Only the changed keys are listed; every other text still comes from the package.
return [
    'label' => 'Sorgu Oluşturucu',
    'operators' => [
        'date' => [
            'is_after' => [
                'label' => [
                    'inverse' => 'Sonra Değil',
                ],
            ],
            'is_before' => [
                'label' => [
                    'inverse' => 'Önce Değil',
                ],
            ],
            'is_date' => [
                'label' => [
                    'inverse' => 'Tarih Değildir',
                ],
            ],
            'is_month' => [
                'label' => [
                    'inverse' => 'Ay Değildir',
                ],
            ],
            'is_year' => [
                'label' => [
                    'inverse' => 'Yıl Değildir',
                ],
            ],
            'form' => [
                'mode' => [
                    'label' => 'Tarih Türü',
                    'options' => [
                        'absolute' => 'Belirli Tarih',
                        'relative' => 'Dinamik Zaman Aralığı',
                    ],
                ],
                'preset' => [
                    'label' => 'Zaman Aralığı',
                ],
                'relative_unit' => [
                    'label' => 'Zaman Birimi',
                ],
                'tense' => [
                    'label' => 'Zaman Yönü',
                ],
            ],
        ],
        'number' => [
            'equals' => [
                'label' => [
                    'inverse' => 'Eşit Değildir',
                ],
            ],
        ],
        'relationship' => [
            'equals' => [
                'label' => [
                    'inverse' => 'Sahip Değil',
                ],
            ],
            'has_max' => [
                'label' => [
                    'direct' => 'En Fazla',
                    'inverse' => 'Daha Fazla',
                ],
            ],
            'has_min' => [
                'label' => [
                    'direct' => 'En Az',
                    'inverse' => 'Daha Az',
                ],
            ],
            'is_empty' => [
                'label' => [
                    'inverse' => 'Boş Değil',
                ],
            ],
            'is_related_to' => [
                'label' => [
                    'single' => [
                        'inverse' => 'Eşit Değildir',
                    ],
                ],
            ],
        ],
        'select' => [
            'is' => [
                'label' => [
                    'inverse' => 'Eşit Değildir',
                ],
            ],
        ],
        'text' => [
            'ends_with' => [
                'label' => [
                    'direct' => 'Şununla Biter',
                    'inverse' => 'Şununla Bitmez',
                ],
            ],
            'equals' => [
                'label' => [
                    'inverse' => 'Eşit Değildir',
                ],
            ],
            'starts_with' => [
                'label' => [
                    'direct' => 'Şununla Başlar',
                    'inverse' => 'Şununla Başlamaz',
                ],
            ],
        ],
    ],
    'actions' => [
        'add_rule' => [
            'label' => 'Kural Ekle',
        ],
        'add_rule_group' => [
            'label' => 'Kural Grubu Ekle',
        ],
    ],
    'form' => [
        'or_groups' => [
            'block' => [
                'picker_group' => 'Mantık',
            ],
        ],
    ],
];
