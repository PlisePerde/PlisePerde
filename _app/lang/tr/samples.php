<?php

declare(strict_types=1);

// The fabric sample page.
return [
    'title' => 'Kumaş Numuneleri',
    'intro' => 'Rengi ve dokuyu kendi ışığınızda görün.',
    'cta' => 'Numune İste',
    'free' => 'Numune ücretsizdir.',
    'fee' => 'Numune ücreti: :amount',
    'colour' => 'Renk',
    'search' => 'Kumaş Ara',
    'all' => 'Tümü',
    'no_match' => 'Bu süzgeçlere uyan kumaş yok.',
    'empty' => 'Şu anda numune gönderilmiyor.',
    'to_cart' => 'Sepete Git',
    'too_many' => 'Çok sık istek yapıldı. Biraz sonra yeniden deneyin.',
    'max' => 'Her siparişte en çok :count numune',
    'in_cart' => 'Sepette',
    'chosen' => '{1} :count / :max numune seçildi|[2,*] :count / :max numune seçildi',
    'chosen_open' => '{1} :count numune seçildi|[2,*] :count numune seçildi',
    'limit_reached' => 'Numune sınırı doldu.',
    'locked' => 'Sınır Doldu',
    'clear' => 'Süzgeçleri Temizle',
    'tray' => 'Seçilen Numuneler',
    'series' => 'Seri',
    'set_count' => '{1} 1 kumaş|[2,*] :count kumaş',
    'picker_label' => 'Kumaşları Seçin',
    'picker_status' => 'Seçilen: :chosen · Kalan hak: :left',
    'picker_none' => 'Sepete eklemek için en az bir kumaş seçin.',
    'picker_added' => '{1} 1 numune sepete eklendi.|[2,*] :count numune sepete eklendi.',
    // Structured data of a sample set (ADR-0834).
    'schema' => [
        'unit' => 'numune',
        'free' => 'Ücretsiz',
        'fabric_count' => 'Setteki kumaş sayısı',
        'max_per_order' => 'Sipariş başına en çok numune',
        'fee' => 'Numune ücreti',
        'shipping' => 'Numune kargosu',
    ],
];
