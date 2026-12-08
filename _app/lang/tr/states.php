<?php

declare(strict_types=1);

// Durum panelleri, görsel yedeği, yeniden dene bloğu ve eşzamansız bölge.
return [
    'variants' => [
        'empty' => ['title' => 'Henüz Burada Bir Şey Yok', 'message' => 'Gösterilecek bir şey olduğunda burada görünecek.'],
        'no_results' => ['title' => 'Sonuç Bulunamadı', 'message' => 'Başka bir arama sözcüğü deneyin veya bazı filtreleri kaldırın.'],
        'error' => ['title' => 'Bir Sorun Oluştu', 'message' => 'İsteğinizi tamamlayamadık. Lütfen tekrar deneyin.'],
        'offline' => ['title' => 'Çevrimdışısınız', 'message' => 'İnternet bağlantınızı kontrol edip tekrar deneyin.'],
        'maintenance' => ['title' => 'Bakım Çalışması Yapıyoruz', 'message' => 'Mağaza güncelleniyor, kısa süre içinde yeniden açılacak.'],
        'forbidden' => ['title' => 'Erişim İzniniz Yok', 'message' => 'Hesabınız bu sayfayı açamaz. Başka bir hesapla giriş yapın veya bize ulaşın.'],
        'session_expired' => ['title' => 'Oturumunuzun Süresi Doldu', 'message' => 'Güvenliğiniz için oturumunuz kapatıldı. Devam etmek için yeniden giriş yapın.'],
        'not_found' => ['title' => 'Sayfa Bulunamadı', 'message' => 'Sayfa taşınmış olabilir ya da adreste yazım hatası olabilir.'],
        'partial_failure' => ['title' => 'Sayfanın Bir Bölümü Yüklenemedi', 'message' => 'Sayfanın geri kalanı çalışıyor. Bu bölümü yeniden yüklemeyi deneyin.'],
        'rate_limited' => ['title' => 'Çok Fazla Deneme Yapıldı', 'message' => 'Lütfen yeniden denemeden önce biraz bekleyin.'],
    ],
    'retry' => 'Tekrar Dene',
    'retrying' => 'Yeniden Deneniyor',
    'report' => 'Sorun Bildir',
    'image' => ['unavailable' => 'Görsel Yüklenemedi', 'reload' => 'Görseli Yeniden Yükle'],
    'async' => ['loading' => 'Yükleniyor'],
    'retry_block' => ['message' => 'Bu bölüm yüklenemedi.'],
];
