<?php

declare(strict_types=1);

/**
 * Overrides Filament's Turkish table texts. The empty state replaces the stock text, which puts the plural model
 * label in front of "Yok"; headings, labels and buttons are in title case.
 * Only the changed keys are listed.
 */
return [
    'empty' => [
        'heading' => 'Henüz Kayıt Yok',
        'description' => 'Başlamak için yeni bir kayıt oluşturun.',
    ],
    'column_manager' => [
        'actions' => [
            'apply' => [
                'label' => 'Sütunları Uygula',
            ],
            'reorder' => [
                'label' => 'Sütunu Yeniden Sırala',
            ],
            'move_up' => [
                'label' => ':column Sütununu Yukarı Taşı',
            ],
            'move_down' => [
                'label' => ':column Sütununu Aşağı Taşı',
            ],
        ],
        'position' => ':count içinde :position. sıra.',
        'position_in_group' => ':group içinde :count sütundan :position. sıra.',
        'reordered' => ':column, :count içinde :position. sıraya taşındı.',
        'reordered_deferred' => ':column, :count içinde :position. sıraya taşındı. Değişiklikleri kaydetmek için sütunları uygulayın.',
        'reordered_in_group' => ':column, :group içinde :count sütundan :position. sıraya taşındı.',
        'reordered_in_group_deferred' => ':column, :group içinde :count sütundan :position. sıraya taşındı. Değişiklikleri kaydetmek için sütunları uygulayın.',
    ],
    'actions' => [
        'disable_reordering' => [
            'label' => 'Sıralamayı Bitir',
        ],
        'enable_reordering' => [
            'label' => 'Kayıtları Sırala',
        ],
        'open_bulk_actions' => [
            'label' => 'Toplu İşlemler',
        ],
        'column_manager' => [
            'label' => 'Sütunları Göster/Gizle',
        ],
        'reorder_record' => [
            'label' => ':key Öğesini Yeniden Sırala',
        ],
        'toggle_record_content' => [
            'label' => ':key Öğesini Genişlet/Daralt',
        ],
        'move_record_up' => [
            'label' => ':label Kaydını Yukarı Taşı',
        ],
        'move_record_down' => [
            'label' => ':label Kaydını Aşağı Taşı',
        ],
    ],
    'filters' => [
        'actions' => [
            'apply' => [
                'label' => 'Filtreleri Uygula',
            ],
            'remove' => [
                'label' => 'Filtreyi Kaldır',
            ],
            'remove_all' => [
                'label' => 'Tüm Filtreleri Kaldır',
                'tooltip' => 'Tüm Filtreleri Kaldır',
            ],
        ],
        'indicator' => 'Aktif Filtreler',
        'trashed' => [
            'label' => 'Silinmiş Kayıtlar',
            'only_trashed' => 'Sadece Silinmiş Kayıtlar',
            'with_trashed' => 'Silinmiş Kayıtlarla Birlikte',
            'without_trashed' => 'Silinmiş Kayıtlar Olmadan',
        ],
    ],
    'grouping' => [
        'fields' => [
            'group' => [
                'label' => 'Şuna Göre Grupla',
            ],
            'direction' => [
                'label' => 'Grup Yönü',
            ],
        ],
    ],
    'selection_indicator' => [
        'actions' => [
            'select_all' => [
                'label' => 'Tüm :count Kaydı Seç ',
            ],
            'deselect_all' => [
                'label' => 'Tüm Seçimleri Kaldır',
            ],
        ],
    ],
    'sorting' => [
        'fields' => [
            'column' => [
                'label' => 'Şuna Göre Sırala',
            ],
            'direction' => [
                'label' => 'Sıralama Yönü',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Değişiklik kaydediliyor...',
            'saved' => 'Değişiklik kaydedildi.',
            'failure' => 'Kayıt doğrulanamadı. Yeniden denemeden önce sayfayı yenileyin.',
            'unavailable' => 'Bu öğe artık düzenlenemiyor.',
        ],
    ],
    'reordering' => [
        'position' => ':label, :count içinde :position. sırada.',
        'moved' => ':label, :count içinde :position. sıraya taşındı.',
    ],
];
