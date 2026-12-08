<?php

declare(strict_types=1);

return [
    '401' => [
        'title' => 'Giriş Yapmanız Gerekiyor',
        'description' => 'Bu sayfayı görmek için hesabınıza giriş yapın.',
    ],
    '403' => [
        'title' => 'Bu Sayfaya Erişiminiz Yok',
        'description' => 'Doğru hesapla giriş yaptığınızdan emin olun.',
    ],
    '404' => [
        'title' => 'Sayfa Bulunamadı',
        'description' => 'Aradığınız sayfa taşınmış veya kaldırılmış olabilir.',
    ],
    '410' => [
        'title' => 'Bu İçerik Artık Yayında Değil',
        'description' => 'Benzer ürünlere göz atabilirsiniz.',
    ],
    '419' => [
        'title' => 'Oturumunuzun Süresi Doldu',
        'description' => 'Güvenliğiniz için sayfayı yenileyip tekrar deneyin.',
    ],
    '429' => [
        'title' => 'Çok Fazla Deneme Yapıldı',
        'description' => 'Lütfen :wait sonra tekrar deneyin.',
    ],
    '500' => [
        'title' => 'Beklenmeyen Bir Hata Oluştu',
        'description' => 'Sorunu kaydettik. Destek için hata kodu: :reference',
    ],
    '503' => [
        'title' => 'Kısa Bir Bakım Yapıyoruz',
        'description' => 'Çok yakında geri döneceğiz.',
    ],
    'label' => 'Hata :code',
    'unavailable' => [
        'title' => 'Bu İçerik Bu Dilde Mevcut Değil',
        'description' => 'İçeriği aşağıdaki dillerde okuyabilirsiniz.',
    ],
    'not_found' => [
        'search_title' => 'Aradığınızı Bulalım',
        'search_hint' => 'Ürün, kategori veya sayfa adı yazın; size en yakın sonuçları gösterelim.',
        'popular' => 'En Çok Aranan',
        'similar' => 'Bunu mu Arıyordunuz?',
        'categories' => 'Kategorilere Göz Atın',
        'help' => 'Size Yardımcı Olalım',
        'measure' => ['title' => 'Ölçünüzü Girin', 'text' => 'Ölçünüzü yazın, fiyatı anında görün.'],
        'showroom' => ['title' => 'Showroom Randevusu', 'text' => 'Kumaşları yerinde görmek için randevu alın.'],
        'whatsapp' => ['title' => 'WhatsApp ile Yazın', 'text' => 'Sorunuzu yazın, hemen yanıtlayalım.'],
    ],
    'actions' => [
        'home' => 'Ana Sayfa',
        'admin_home' => 'Yönetim Paneline Dön',
        'retry' => 'Tekrar Dene',
        'refresh' => 'Sayfayı Yenile',
        'sign_in' => 'Giriş Yap',
        'call' => 'Ara',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-posta Gönder',
        'return_at' => 'Tahmini dönüş: :time',
    ],
];
