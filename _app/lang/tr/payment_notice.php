<?php

declare(strict_types=1);

return [
    'greeting' => 'Merhaba,',
    'view_order' => 'Siparişi Görüntüle',
    'payment_failed' => [
        'subject' => ':number numaralı siparişiniz için ödeme alınamadı',
        'body' => ':number numaralı siparişiniz için kontrol edilen ödeme tamamlanmadı, tutar kartınızdan çekilmedi. Sipariş sayfasından ödemeyi yeniden deneyebilirsiniz.',
    ],
    'cash_on_delivery' => [
        'subject' => 'Siparişiniz alındı, kapıda ödeme onayı bekleniyor (:number)',
        'body' => ':number numaralı siparişiniz alındı. Ekibimiz siparişi en geç :hours saat içinde onaylar; onaydan sonra siparişiniz hazırlanır ve ödemeyi teslimatta yaparsınız. Şimdi ödeme yapmanız gerekmez. Süreci sipariş sayfasından izleyebilirsiniz.',
    ],
    'transfer_rejected' => [
        'subject' => ':number numaralı siparişiniz için havale onaylanamadı',
        'body' => ':number numaralı siparişiniz için gönderdiğiniz ödeme onaylanamadı. Sipariş sayfasından yeni bir dekont yükleyebilirsiniz.',
        'short_body' => ':number numaralı siparişiniz için gelen tutar :amount eksik. Eksik tutarı aynı hesaba gönderip sipariş sayfasından dekontu yükleyin.',
    ],
    'delivery_date' => [
        'subject' => ':number numaralı siparişinizin teslim tarihi değişti',
        'body' => ':number numaralı siparişinizin en geç teslim tarihi :old yerine :new olarak güncellendi.',
        'reason' => 'Neden: :reason',
    ],
];
