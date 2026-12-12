<?php

declare(strict_types=1);

// Notifications of the store app (spec 092): a title and one line per message; the sender fills in :number and the other values.
return [
    'order_received' => ['title' => 'Siparişiniz alındı', 'body' => ':number numaralı siparişiniz alındı.'],
    'order_shipped' => ['title' => 'Siparişiniz kargoda', 'body' => ':number numaralı siparişiniz kargoya verildi.'],
    'order_cancelled' => ['title' => 'Siparişiniz iptal edildi', 'body' => ':number numaralı siparişiniz iptal edildi.'],
    'order_in_production' => ['title' => 'Siparişiniz üretimde', 'body' => ':number numaralı siparişiniz üretime alındı.'],
    'bank_transfer_instructions' => ['title' => 'Havale bekleniyor', 'body' => ':number numaralı siparişiniz için :amount havale bekliyoruz. Ayrıntı siparişinizde.'],
    'bank_transfer_expired' => ['title' => 'Ödeme süresi doldu', 'body' => 'Ödeme süresi dolduğu için :number numaralı siparişiniz iptal edildi.'],
    'payment_failed' => ['title' => 'Ödeme alınamadı', 'body' => ':number numaralı siparişinizin ödemesi alınamadı. Yeniden deneyebilirsiniz.'],
    'delivery_date_changed' => ['title' => 'Teslim tarihi güncellendi', 'body' => ':number numaralı siparişinizin teslim tarihi :date olarak güncellendi.'],
    'return_status' => ['title' => 'İade talebiniz', 'body' => ':number numaralı siparişinizin iade talebi: :status.'],
];
