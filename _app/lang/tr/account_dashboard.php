<?php

declare(strict_types=1);

return [
    'greeting' => 'Merhaba, :name',
    'subtitle' => 'Siparişlerinizi, randevularınızı ve hesap bilgilerinizi buradan yönetin.',
    'dealer_code' => 'Bayi Kodu :code',
    'actions' => [
        'title' => 'Sizi Bekleyenler',
        'bank_transfer' => [
            'title' => ':number numaralı siparişin ödemesi bekleniyor',
            'detail' => 'Havale/EFT için son tarih: :date. Süre dolarsa sipariş iptal olur.',
            'label' => 'Ödeme Bilgileri',
        ],
        'appointment' => [
            'title' => 'Yaklaşan randevu: :kind',
            'detail' => ':date · :status',
            'label' => 'Randevularım',
        ],
        'reviews' => [
            'title' => 'Değerlendirmenizi bekleyen :count ürün var',
            'detail' => 'Deneyiminiz diğer müşterilere yol gösterir.',
            'label' => 'Değerlendir',
        ],
        'returns' => [
            'title' => 'Devam eden :count iade talebiniz var',
            'detail' => 'Durumu ve para iadesi bilgisini iade sayfasından izleyin.',
            'label' => 'İadelerim',
        ],
        'service_requests' => [
            'title' => 'Devam eden :count servis talebiniz var',
            'detail' => 'Talebin aşamasını ve yanıtları servis sayfasından görün.',
            'label' => 'Servis Taleplerim',
        ],
    ],
    'active_order' => [
        'title' => 'Siparişiniz Nerede?',
        'empty' => 'Henüz sürmekte olan siparişiniz yok.',
        'status' => 'Durum',
        'carrier' => 'Takip No',
        'details' => 'Sipariş Detayı',
    ],
    'recent_orders' => [
        'title' => 'Son Siparişler',
        'all' => 'Tüm Siparişleri Gör',
    ],
    'profile' => [
        'progress' => ':total adımdan :done tanesi tamam.',
        'done' => 'Tamamlandı',
        'complete' => 'Tamamla',
        'benefit' => [
            'name' => 'Siparişleriniz ve belgeleriniz doğru isimle hazırlanır.',
            'email' => 'Sipariş bilgileri ve şifre yenileme güvenle size ulaşır.',
            'phone' => 'Telefonla giriş yapabilir, teslimat için size ulaşabiliriz.',
            'phone_saved' => 'Teslimat ve montaj için size kolayca ulaşırız.',
            'address' => 'Sonraki siparişinizde adres yazmadan ilerlersiniz.',
            'consent' => 'Hangi kanaldan haber almak istediğinize siz karar verirsiniz.',
        ],
        'title' => 'Hesabınızı Tamamlayın',
        'percent' => 'Hesabınız %:percent tamamlandı',
        'missing' => [
            'phone_saved' => 'Telefon numaranızı ekleyin',
            'name' => 'Adınızı ve soyadınızı ekleyin',
            'email' => 'E-posta adresinizi doğrulayın',
            'phone' => 'Telefon numaranızı doğrulayın',
            'address' => 'Bir teslimat adresi kaydedin',
            'consent' => 'E-posta ve SMS izin tercihinizi kaydedin',
        ],
    ],
    'help' => [
        'whatsapp_name' => 'WhatsApp',
        'phone' => 'Telefon',
        'email' => 'E-Posta',
        'hours' => 'Çalışma Saatleri',
        'title' => 'Yardıma mı İhtiyacınız Var?',
        'subtitle' => 'Ölçü, sipariş veya montaj için bize ulaşın.',
        'whatsapp' => 'WhatsApp ile Yazın',
    ],
    'quick' => [
        'windows' => 'Pencerelerim',
        'title' => 'Hızlı İşlemler',
        'shop' => 'Alışverişe Devam Et',
        'measure' => 'Ölçüm Randevusu Al',
        'orders' => 'Siparişlerim',
        'return' => 'İade Talebi',
        'service' => 'Servis Talebi',
        'invoices' => 'Faturalarım',
        'addresses' => 'Adreslerim',
    ],
    'arrivals' => [
        'title' => 'Yeni Gelenler',
        'subtitle' => 'Koleksiyona son eklenen ürünler.',
    ],
];
