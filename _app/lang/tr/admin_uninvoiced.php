<?php

declare(strict_types=1);

return [
    'delivered_at' => 'Teslim Tarihi',
    'due' => 'Düzenleme Süresi',
    'not_delivered' => 'Teslim Edilmedi',
    'days_left' => ':days gün kaldı',
    'overdue' => 'Gecikti (:days Gün)',
    'title' => 'Faturası Kesilmemiş Siparişler',
    'placed_at' => 'Sipariş Tarihi',
    'reason' => 'Neden',
    'empty' => 'Satışı yapılan her siparişin belgesi kesilmiş.',
    'export_columns' => [
        'order_number' => 'Sipariş No',
        'placed_at' => 'Sipariş Tarihi',
        'status' => 'Durum',
        'currency' => 'Para Birimi',
        'total' => 'Toplam',
        'reason' => 'Neden',
    ],
    'reasons' => [
        'foreign_currency' => 'Döviz siparişi: belge kuralı bekliyor (Q-15)',
        'approval' => 'Yurt dışı satış: muhasebe onayı bekliyor',
        'failed' => 'Entegratör Hatası',
        'pending' => 'Belge Bekliyor',
        'missing' => 'Belge Kaydı Yok',
    ],
];
