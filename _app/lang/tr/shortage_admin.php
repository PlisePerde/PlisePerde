<?php

declare(strict_types=1);

return [
    'title' => 'Malzeme Eksikleri',
    'material' => 'Malzeme',
    'order' => 'Sipariş',
    'quantity' => 'Miktar',
    'expected' => 'Beklenen Tarih',
    'lead_days' => 'Tedarik Günü',
    'status' => 'Durum',
    'created' => 'Oluşma',
    'allocate' => 'Malzeme İçin Stoktan Karşıla',
    'allocate_confirm' => 'Bu işlem, malzemenin tüm açık eksiklerini stoktan sırayla karşılar; yalnız bu satırı değil. Devam edilsin mi?',
    'cancel' => 'İptal Et',
    'allocated' => 'Bu malzemenin açık eksikleri sırayla karşılandı; karşılanan eksik sayısı: :count',
    'cancelled' => 'Eksik iptal edildi.',
    'not_allowed' => 'İşlem yapılamadı: eksik artık açık değil.',
    'empty' => 'Açık malzeme eksiği yok',
    'empty_description' => 'Stok yetmeyen sipariş satırı olduğunda burada sıralanır.',
    'statuses' => [
        'open' => 'Açık',
        'covered' => 'Karşılandı',
        'cancelled' => 'İptal Edildi',
    ],
];
