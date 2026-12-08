<?php

declare(strict_types=1);

return [
    'title' => [
        'received' => 'Siparişiniz Alındı',
        'payment_incomplete' => 'Ödeme Tamamlanmadı',
        'awaiting_payment' => 'Siparişiniz Alındı',
        'awaiting_cod' => 'Siparişiniz Alındı',
        'preparing' => 'Siparişiniz Hazırlanıyor',
        'shipped' => 'Siparişiniz Kargoda',
        'delivered' => 'Siparişiniz Teslim Edildi',
        'expired' => 'Siparişin Süresi Doldu',
        'cancelled' => 'Siparişiniz İptal Edildi',
    ],
    'lead' => [
        'awaiting_cod' => 'Siparişinizi en geç :hours saat içinde onaylayacağız; onaydan sonra hazırlanır ve ödemeyi teslimatta yaparsınız. Şimdi ödeme yapmanız gerekmez. Onay bilgisi e-postayla da gelir.',
        'payment_incomplete' => 'Kart ödemeniz tamamlanmadığı için siparişiniz henüz onaylanmadı. Aşağıdaki düğmeyle ödemeyi yeniden deneyebilirsiniz.',
        'expired' => 'Ödeme süresi içinde ödeme alınamadığı için sipariş otomatik olarak iptal edildi. Aynı ölçülerle yeniden sipariş verebilirsiniz.',
    ],
    'reason' => [
        'cod_refused' => 'Kapıda ödemeli teslimat kabul edilmedi.',
        'customer_cancelled' => 'İptal talebiniz üzerine sipariş iptal edildi.',
        'customer_request_approved' => 'İptal talebiniz onaylandı.',
        'consent_withdrawn' => 'Gerekli onay geri çekildiği için sipariş iptal edildi.',
        'stock_issue' => 'Ürün temin edilemediği için sipariş iptal edildi.',
        'other' => 'Sipariş ekibimiz tarafından iptal edildi. Ayrıntı için bizimle iletişime geçebilirsiniz.',
    ],
    'retry' => 'Başka Kartla Dene',
    'bank' => 'Havale İçin WhatsApp’tan Yazın',
    'whatsapp' => 'WhatsApp ile Bize Yazın',
    'link_expired' => 'Sipariş bağlantısının süresi doldu. Sipariş numaranız ve e-posta adresinizle yeni bir bağlantı isteyebilirsiniz.',
    'packages' => 'Pakettekiler',
];
