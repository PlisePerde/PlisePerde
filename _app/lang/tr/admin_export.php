<?php

declare(strict_types=1);

return [
    'password' => 'Şifreniz',
    'password_help' => 'Dışa aktarma kişisel veya hassas veri taşır; devam etmek için şifrenizi girin.',
    'ready' => 'Dışa aktarma hazır: :file. Muhasebe dışa aktarma sayfasından indirebilirsiniz.',
    'failed' => 'Dışa aktarma hazırlanamadı: :file. Lütfen daha kısa bir tarih aralığıyla yeniden deneyin.',
    'queued' => 'Aralık uzun olduğu için dosya arka planda hazırlanıyor; hazır olunca bildirim gelecek.',
    'ready_files' => 'Hazır Dosyalar',
    'download_file' => 'İndir',
    'expires' => 'Son İndirme Zamanı',
    'refund_excess' => 'Kullanılmayan Bakiyeyi Karta İade Et',
    'excess_refunded' => 'Kullanılmayan iade bakiyesi karta iade edildi.',
    'sheet_headers' => [
        'bulk_price' => [
            'target_type' => 'Hedef Türü',
            'target_id' => 'Hedef No',
            'product' => 'Ürün',
            'item' => 'Kalem',
            'current_price' => 'Güncel Fiyat',
            'new_price' => 'Yeni Fiyat',
        ],
        'materials' => [
            'code' => 'Malzeme Kodu',
            'name' => 'Malzeme Adı',
            'kind' => 'Tür',
            'unit' => 'Birim',
            'waste_percent' => 'Fire Yüzdesi',
        ],
    ],
];
