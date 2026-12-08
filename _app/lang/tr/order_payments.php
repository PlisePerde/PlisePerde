<?php

declare(strict_types=1);

return [
    'related' => [
        'title' => 'Bağlı Kayıtlar',
        'none' => 'Bağlı kayıt yok.',
        'kind' => 'Tür',
        'number' => 'Numara',
        'invoice' => 'Fatura',
        'shipment' => 'Gönderi',
        'production' => 'Üretim İşi',
        'appointment' => 'Randevu',
        'return' => 'İade Talebi',
        'service' => 'Servis Talebi',
        'message' => 'Gönderilen İleti',
    ],
    'references' => [
        'action' => 'Sağlayıcı Referansları',
        'payment_id' => 'Sağlayıcı Ödeme Kimliği',
        'conversation_key' => 'Konuşma Anahtarı',
        'status' => 'Deneme Durumu',
        'at' => 'Zaman',
    ],
    'attempt_statuses' => [
        'pending' => 'Bekliyor',
        'requires_action' => 'Müşteri Adımı Bekliyor',
        'processing' => 'İşleniyor',
        'succeeded' => 'Başarılı',
        'failed' => 'Başarısız',
        'unknown' => 'Sonucu Bilinmiyor',
        'cancelled' => 'İptal',
        'expired' => 'Süresi Doldu',
    ],
    'methods' => [
        'iyzico' => 'Kart (iyzico)',
        'paytr' => 'Kart (PayTR)',
        'bank_transfer' => 'Havale/EFT',
        'cash_on_delivery' => 'Kapıda Ödeme',
    ],
    'title' => 'Ödemeler',
    'none' => 'Ödeme denemesi yok.',
    'method' => 'Ödeme Yöntemi',
    'due' => 'Ödeme Süresi Sonu',
    'transfer_notice' => 'Havale Bildirimi',
];
