<?php

declare(strict_types=1);

return [
    'title' => 'Otomasyonlar',
    'automation' => 'Otomasyon',
    'kind' => 'Tür',
    'channels' => 'Kanallar',
    'status' => 'Durum',
    'stats' => 'Son :days gün (gönderilen / atlanan / hata)',
    'switch_on' => 'Aç',
    'switch_off' => 'Kapat',
    'switched_on' => 'Otomasyon açıldı.',
    'switched_off' => 'Otomasyon kapatıldı; bekleyen adımlar iptal edildi.',
    'send_test' => 'Test Gönder',
    'send_test_help' => 'Test e-postası yalnız kendi adresinize gider ve istatistiklere sayılmaz.',
    'test_sent' => 'Test e-postası :address adresine gönderildi.',
    'language' => 'Dil',
    'kinds' => [
        'transactional' => 'İşlemsel',
        'commercial' => 'Ticari',
        'internal' => 'İç Uyarı',
    ],
    'ch' => [
        'email' => 'E-Posta',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'panel' => 'Panel',
    ],
    'name' => [
        'abandoned_cart' => 'Terk Edilmiş Sepet',
        'review_invite' => 'Değerlendirme Daveti',
        'back_in_stock' => 'Tekrar Stokta',
        'low_stock' => 'Düşük Stok Uyarısı',
        'bank_transfer_reminder' => 'Havale Hatırlatma',
    ],
    'back_in_stock_mismatch' => 'Otomasyon açık, ama butonlar şu alanlarda kapalı: :areas.',
    'areas' => [
        'product_slider' => 'Ürün Slaytları',
        'product_card' => 'Ürün Kartı',
        'category' => 'Kategori',
        'search' => 'Arama Sonucu',
    ],
];
