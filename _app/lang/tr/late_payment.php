<?php

declare(strict_types=1);

return [
    'alert' => [
        'succeeded' => ':order siparişine gelen :amount ödeme iade edildi.',
        'unknown' => ':order siparişine gelen :amount ödemenin iadesi başlatıldı, sonucu bekleniyor.',
        'failed' => ':order siparişine gelen :amount ödeme iade edilemedi. Elle iade gerekiyor.',
        'manual' => ':order siparişine gelen :amount ödeme otomatik iade edilemiyor. Elle iade gerekiyor.',
    ],
    'cause' => [
        'order_closed' => 'Ödeme, sipariş iptal edildikten veya ödeme süresi dolduktan sonra geldi. Sipariş durumu değiştirilmedi.',
        'already_paid' => 'Sipariş daha önce ödenmişti; bu ikinci bir tahsilat. Sipariş durumu değiştirilmedi.',
        'amount_mismatch' => 'Tahsil edilen tutar sipariş toplamıyla aynı değil. Sipariş “Ödeme bekleniyor” durumunda kaldı.',
    ],
];
