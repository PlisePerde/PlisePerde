<?php

declare(strict_types=1);

return [
    'shipping_service' => 'Standart Kargo',
    'quick_filters' => 'Hızlı filtreler',
    'params' => [
        'features' => 'ozellik',
        'color' => 'renk', 'light' => 'isik', 'mechanism' => 'mekanizma', 'fabric' => 'kumas', 'mounting' => 'montaj',
        'min' => 'min', 'max' => 'max', 'stock' => 'stok', 'sale' => 'kampanya', 'rating' => 'puan',
        'width' => 'en', 'height' => 'boy', 'sort' => 'sirala', 'page' => 'sayfa',
    ],
    'sort_values' => [
        'recommended' => 'onerilen', 'best_selling' => 'cok-satan', 'newest' => 'yeni',
        'price_asc' => 'fiyat-artan', 'price_desc' => 'fiyat-azalan', 'rating' => 'puan',
    ],
    'light_values' => ['sheer' => 'tul', 'semi_blackout' => 'yari-karartma', 'blackout' => 'tam-karartma'],
    'light_labels' => ['sheer' => 'Tül', 'semi_blackout' => 'Yarı Karartma', 'blackout' => 'Tam Karartma'],
    'groups' => [
        'features' => 'Özellikler',
        'color' => 'Renk', 'light' => 'Işık Geçirgenliği', 'mechanism' => 'Mekanizma', 'fabric' => 'Kumaş', 'mounting' => 'Montaj Şekli',
        'price' => 'Fiyat (:currency)', 'availability' => 'Stok ve Kampanya', 'rating' => 'Puan', 'size' => 'Ölçüye Uygun',
    ],
    'sorts' => [
        'recommended' => 'Önerilen', 'best_selling' => 'En Çok Satan', 'newest' => 'En Yeniler',
        'price_asc' => 'Fiyat: Düşükten Yükseğe', 'price_desc' => 'Fiyat: Yüksekten Düşüğe', 'rating' => 'Puan',
    ],
    'in_stock' => 'Yalnız Stokta Olanlar',
    'on_sale' => 'Kampanyalı Ürünler',
    'rating_from' => ':stars Yıldız ve Üzeri',
    'width_cm' => 'En (cm)',
    'height_cm' => 'Boy (cm)',
    'clear_all' => 'Tümünü Temizle',
    'show_results' => 'Filtreleri Uygula (:count Ürün)',
    'filter_button' => 'Filtrele (:count)',
    'previous' => 'Önceki Ürünleri Göster',
    'no_results' => 'Bu filtrelerle eşleşen ürün yok.',
    'loaded_more' => ':count ürün daha yüklendi.',
    'price_chip' => ':min – :max',
    'range_error' => 'Ölçü :min–:max cm arasında bir sayı olmalı.',
    'range' => ':from–:to / :total ürün',
    'remove_last' => 'Son Filtreyi Kaldır: :label',
    'update_failed' => 'Liste güncellenemedi. Bağlantınızı kontrol edip yeniden deneyin.',
    'sort_button' => 'Sırala',
    'view_grid' => 'Izgara Görünümü',
    'view_list' => 'Liste Görünümü',
    'columns_label' => 'Satırdaki ürün sayısı',
    'columns_choice' => '{1} Satırda :count ürün|[2,*] Satırda :count ürün',
    'view_label' => 'Görünüm',
    'other_categories' => 'Diğer Kategoriler',
];
