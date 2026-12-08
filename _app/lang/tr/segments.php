<?php

declare(strict_types=1);

return [
    'title' => 'Müşteri Segmentleri',
    'name' => 'Ad',
    'code' => 'Kod',
    'match_mode' => 'Eşleşme',
    'modes' => ['all' => 'Tüm Kurallar', 'any' => 'Herhangi Bir Kural'],
    'active' => 'Etkin',
    'rules' => 'Kurallar',
    'add_rule' => 'Kural Ekle',
    'metric' => 'Ölçüt',
    'metrics' => [
        'first_order' => 'İlk Alışveriş (1 = Hiç Siparişi Yok)',
        'order_count' => 'Sipariş Sayısı',
        'total_spent_minor' => 'Toplam Harcama (:currency, KDV Dâhil)',
        'last_order_days_ago' => 'Son Siparişten Beri Geçen Gün',
        'customer_group' => 'Müşteri Grubu',
        'has_consent' => 'E-Posta İzni Var (1 = Var)',
    ],
    'operator' => 'İşleç',
    'operators' => ['eq' => 'Eşittir', 'gte' => 'En Az', 'lte' => 'En Çok'],
    'value' => 'Değer',
    'customer_group' => 'Müşteri Grubu',
    'window_days' => 'Son Kaç Gün (boşsa tüm zaman)',
    'members' => 'Üye Sayısı',
    'last_computed' => 'Son Hesaplama',
    'recompute' => 'Yeniden Hesapla',
    'recomputed' => ':count müşteri segmentte.',
];
