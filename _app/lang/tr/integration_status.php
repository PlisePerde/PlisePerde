<?php

declare(strict_types=1);

/*
| Integration status cards (ICR-70).
*/

return [
    'e_invoice_elsewhere' => 'e-Fatura sürücüsü ve erişim bilgileri yalnız e-Fatura sayfasından değiştirilir.',
    'open_e_invoice' => 'E-Fatura Sayfasını Aç',
    'instagram' => [
        'title' => 'Instagram Akışı',
        'state' => 'Durum',
        'last_success' => 'Son Başarılı Çekim',
        'last_error' => 'Son Hata',
        'states' => [
            'not_connected' => 'Bağlı Değil',
            'connected' => 'Bağlı',
            'expired' => 'Erişim Belirtecinin Süresi Dolmuş',
            'error' => 'Hata var; akış boş gösteriliyor',
            'pending' => 'Henüz çekilmedi; ilk çekim bekleniyor',
        ],
    ],
];
