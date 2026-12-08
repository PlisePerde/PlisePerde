<?php

declare(strict_types=1);

// Title case for the package's Turkish headings, labels and buttons.
// Only the changed keys are listed; every other text still comes from the package.
return [
    'builder' => [
        'actions' => [
            'add' => [
                'label' => ':Label Listesine Ekle',
                'modal' => [
                    'heading' => ':Label Listesine Ekle',
                ],
            ],
            'add_between' => [
                'label' => 'Bloklar Arasına Ekle',
                'modal' => [
                    'heading' => ':Label Listesine Ekle',
                ],
            ],
            'move_down' => [
                'label' => 'Aşağı Taşı',
            ],
            'move_up' => [
                'label' => 'Yukarı Taşı',
            ],
            'collapse_all' => [
                'label' => 'Tümünü Daralt',
            ],
            'expand_all' => [
                'label' => 'Tümünü Genişlet',
            ],
        ],
        'reordering' => [
            'item' => 'Blok',
            'position' => ':label, :count içinde :position. sırada',
            'moved' => ':label, :count içinde :position. sıraya taşındı',
        ],
        'block_picker' => [
            'no_search_results_message' => 'Aramanızla eşleşen blok yok.',
            'search_prompt' => 'Blok ara',
        ],
    ],
    'color_picker' => [
        'panel_label' => 'Renk Seçici',
    ],
    'checkbox_list' => [
        'actions' => [
            'deselect_all' => [
                'label' => 'Tüm Seçimi Kaldır',
            ],
            'select_all' => [
                'label' => 'Tümünü Seç',
            ],
        ],
        'required_description' => 'En az bir seçenek seçin.',
    ],
    'file_upload' => [
        'actions' => [
            'open' => [
                'label' => 'Yeni Sekmede Aç',
            ],
        ],
        'editor' => [
            'label' => 'Görsel Düzenleyici',
            'actions' => [
                'drag_crop' => [
                    'label' => 'Sürükleme Modu "Kırpma"',
                ],
                'drag_move' => [
                    'label' => 'Sürükleme Modu "Taşıma"',
                ],
                'flip_horizontal' => [
                    'label' => 'Görüntüyü Yatay Olarak Çevir',
                ],
                'flip_vertical' => [
                    'label' => 'Görüntüyü Dikey Olarak Çevir',
                ],
                'move_down' => [
                    'label' => 'Görüntüyü Aşağı Taşı',
                ],
                'move_left' => [
                    'label' => 'Görüntüyü Sola Taşı',
                ],
                'move_right' => [
                    'label' => 'Görüntüyü Sağa Taşı',
                ],
                'move_up' => [
                    'label' => 'Görüntüyü Yukarı Taşı',
                ],
                'rotate_left' => [
                    'label' => 'Görüntüyü Sola Döndür',
                ],
                'rotate_right' => [
                    'label' => 'Görüntüyü Sağa Döndür',
                ],
                'set_aspect_ratio' => [
                    'label' => 'En Boy Oranını :ratio Olarak Ayarla',
                ],
                'zoom_100' => [
                    'label' => 'Görüntüyü %100 Yakınlaştır',
                ],
            ],
            'aspect_ratios' => [
                'label' => 'En Boy Oranı',
            ],
        ],
        'placeholder' => 'Yüklenmiş dosya yok',
    ],
    'key_value' => [
        'actions' => [
            'add' => [
                'label' => 'Satır Ekle',
            ],
            'delete' => [
                'label' => 'Satır Sil',
            ],
            'reorder' => [
                'label' => 'Satır Sırala',
            ],
            'move_down' => [
                'label' => 'Aşağı Taşı',
            ],
            'move_up' => [
                'label' => 'Yukarı Taşı',
            ],
        ],
        'columns' => [
            'reorder' => [
                'label' => 'Yeniden Sırala',
            ],
        ],
        'reordering' => [
            'row' => 'Satır',
            'position' => ':label, :count içinde :position. sırada',
            'moved' => ':label, :count içinde :position. sıraya taşındı',
        ],
    ],
    'repeater' => [
        'actions' => [
            'add' => [
                'label' => ':Label Listesine Ekle',
            ],
            'add_between' => [
                'label' => 'Arasına Yerleştir',
            ],
            'move_down' => [
                'label' => 'Aşağı Taşı',
            ],
            'move_up' => [
                'label' => 'Yukarı Taşı',
            ],
            'collapse_all' => [
                'label' => 'Tümünü Daralt',
            ],
            'expand_all' => [
                'label' => 'Tümünü Genişlet',
            ],
        ],
        'columns' => [
            'reorder' => [
                'label' => 'Yeniden Sırala',
            ],
        ],
        'reordering' => [
            'item' => 'Öğe',
            'position' => ':label, :count içinde :position. sırada',
            'moved' => ':label, :count içinde :position. sıraya taşındı',
        ],
    ],
    'rich_editor' => [
        // The panel of the content editor's boxes (ADR-0763).
        'tools' => [
            'custom_blocks' => 'Ekle',
        ],
        'actions' => [
            'attach_files' => [
                'label' => 'Dosya Yükle',
                'modal' => [
                    'heading' => 'Dosya Yükle',
                    'form' => [
                        'file' => [
                            'label' => [
                                'existing' => 'Dosyayı Değiştir',
                            ],
                        ],
                        'alt' => [
                            'label' => [
                                'new' => 'Açıklama Metni',
                                'existing' => 'Açıklama Metnini Değiştir',
                            ],
                        ],
                    ],
                ],
            ],
            'grid' => [
                'modal' => [
                    'form' => [
                        'preset' => [
                            'label' => 'Ön Ayar',
                        ],
                        'from_breakpoint' => [
                            'label' => 'Kesme Noktasından',
                            'options' => [
                                'xl' => 'Çok Büyük (Xl)',
                                '2xl' => 'İki Kat Büyük (2xl)',
                            ],
                        ],
                        'is_asymmetric' => [
                            'label' => 'İki Asimetrik Sütun',
                        ],
                        'start_span' => [
                            'label' => 'Başlangıç Aralığı',
                        ],
                        'end_span' => [
                            'label' => 'Bitiş Aralığı',
                        ],
                    ],
                ],
            ],
            'link' => [
                'modal' => [
                    'form' => [
                        'should_open_in_new_tab' => [
                            'label' => 'Yeni Sekmede Aç',
                        ],
                    ],
                ],
            ],
            'text_color' => [
                'label' => 'Yazı Rengi',
                'modal' => [
                    'heading' => 'Yazı Rengi',
                    'form' => [
                        'color' => [
                            'options' => [
                                'slate' => 'Kayrak Grisi',
                                'olive' => 'Zeytin Yeşili',
                                'lime' => 'Misket Limonu',
                                'sky' => 'Gök Mavisi',
                            ],
                        ],
                        'custom_color' => [
                            'label' => 'Özel Renk',
                        ],
                    ],
                ],
            ],
            'close_panel' => [
                'label' => 'Paneli Kapat',
            ],
        ],
        'toolbar' => [
            'label' => 'Editör Araç Çubuğu',
        ],
        'custom_blocks' => [
            'actions' => [
                'delete' => [
                    'label' => 'Bloğu Sil',
                ],
                'edit' => [
                    'label' => 'Bloğu Düzenle',
                ],
            ],
            'no_search_results_message' => 'Aramanızla eşleşen blok yok.',
            'search_label' => 'Blok Ara',
            'search_prompt' => 'Blok ara',
        ],
    ],
    'select' => [
        'actions' => [
            'create_option' => [
                'modal' => [
                    'actions' => [
                        'create_another' => [
                            'label' => 'Oluştur & Yeni Oluştur',
                        ],
                    ],
                ],
            ],
            'clear' => [
                'label' => 'Seçimi Temizle',
            ],
            'remove_option' => [
                'label' => ':label Seçimini Kaldır',
            ],
        ],
        'error_message' => 'Seçenekler yüklenemedi. Lütfen yeniden deneyin.',
        'required_description' => 'Bir seçenek seçin.',
        'search_label' => 'Ara',
    ],
    'text_input' => [
        'actions' => [
            'hide_password' => [
                'label' => 'Şifreyi Gizle',
            ],
            'show_password' => [
                'label' => 'Şifreyi Göster',
            ],
        ],
    ],
    'toggle_buttons' => [
        'required_description' => 'En az bir seçenek seçin.',
    ],
];
