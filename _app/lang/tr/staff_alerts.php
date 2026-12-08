<?php

declare(strict_types=1);

return [
    'new_order' => 'Yeni sipariş: :number',
    'new_order_waiting' => 'Yeni sipariş ödeme veya onay bekliyor: :number',
    'new_contact_message' => 'İletişim formundan yeni mesaj geldi.',
    'new_callback' => 'Yeni geri arama talebi geldi.',
    'new_return' => ':number numaralı sipariş için yeni iade talebi açıldı.',
    'new_dealer_application' => 'Yeni bayi başvurusu geldi.',
    'pending_transfer' => ':number numaralı sipariş için havale bildirildi, onayınızı bekliyor.',
    'new_appointment_request' => 'Yeni randevu talebi geldi.',
    'new_service_request' => 'Yeni servis talebi geldi.',
    'appointment' => 'Ekibinize randevu atandı veya tarihi değişti: :when',
    'outbox_dead' => 'Bir gönderim kalıcı olarak başarısız oldu ve yeniden denenmeyecek (:topic, kayıt :id). Sunucu günlüğünü ve ilgili kaydı kontrol edin.',
    'open' => 'Panelde Aç',
    'visit_not_completed' => 'Ekip bir ziyareti tamamlayamadı: :reason',
    'service_assigned' => 'Size bir servis talebi atandı.',
    'low_stock' => [
        'low' => 'Düşük stok: :material eşiğin altına indi.',
        'critical' => 'Kritik stok: :material kritik seviyenin altına indi.',
    ],
    'payment_webhook_unmatched' => 'Bir ödeme bildirimi hiçbir ödeme kaydıyla eşleşmedi (kayıt :event). Ödemeyi sağlayıcı panelinden kontrol edin.',
    'sample_alert' => 'Örnek uyarı: Düşük stok',
];
