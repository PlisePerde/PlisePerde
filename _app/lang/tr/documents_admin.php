<?php

declare(strict_types=1);

return [
    'types' => [
        'order_confirmation' => 'Sipariş Onayı',
        'warranty_certificate' => 'Garanti Belgesi',
        'delivery_receipt' => 'Teslim Tutanağı',
    ],
    'priced_anonymous_refused' => 'Fiyatlı anonim föyü yalnız Yönetici ve Muhasebe basabilir. Müşterili sürümü seçin veya fiyatı kapatın.',
    'preview' => [
        'action' => 'Belge Önizleme',
        'type' => 'Belge',
        'format' => 'Biçim',
        'formats' => ['pdf' => 'PDF', 'html' => 'Tarayıcıdan Yazdır'],
        'types' => ['order_summary' => 'Sipariş Özeti', 'production_sheet' => 'Üretim Föyü (Anonim)', 'picking_list' => 'Toplama Listesi'],
    ],
    'installation_sheet' => [
        'action' => 'Montaj Föyü',
    ],
    'missing_translation' => [
        'title' => 'Belge Çevirisi Eksik (:locale)',
        'body' => ':document üretilemedi. Eksik metinler: :keys',
    ],
];
