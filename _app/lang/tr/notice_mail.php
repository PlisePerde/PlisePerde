<?php

declare(strict_types=1);

return [
    'payment_link' => [
        'subject' => 'Siparişiniz için ödeme bağlantısı: :number',
        'body' => ':number numaralı siparişiniz ödemenizi bekliyor. Aşağıdaki bağlantıdan kartınızla güvenle ödeyebilirsiniz. Bağlantı süreli olup yalnız size özeldir; kimseyle paylaşmayın.',
        'button' => 'Ödemeyi Tamamla',
    ],
    'service_request_status' => [
        'subject' => 'Servis talebinizin durumu: :status',
        'body' => 'Servis talebiniz şu durumda: :status.',
        'button' => 'Servis Talebimi Gör',
    ],
    'bounced' => ['title' => 'E-posta adresinize ulaşamıyoruz', 'body' => 'Gönderdiğimiz e-postalar geri döndü. Sipariş bildirimlerini alabilmek için adresinizi güncelleyin.', 'link' => 'Adresimi güncelle'],
];
