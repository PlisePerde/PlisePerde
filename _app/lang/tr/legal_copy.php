<?php

declare(strict_types=1);

return [
    'pending_number' => 'Sipariş onaylandığında verilir',
    'public_note' => 'sipariş sırasında doldurulur',
    'payment' => [
        'iyzico' => 'iyzico ile Kartla Ödeme',
        'paytr' => 'PayTR ile Kartla Ödeme',
        'bank_transfer' => 'Havale/EFT',
        'cash_on_delivery' => 'Kapıda Ödeme',
    ],
    'line' => [
        'quantity' => ':count adet',
        'unit_price' => 'Birim fiyat (vergiler dâhil): :amount',
        'discount' => 'İndirim: :amount',
        'total' => 'Satır tutarı (vergiler dâhil): :amount',
        'exempt' => 'Cayma hakkı kapsamı dışında (ölçüye özel)',
        'withdrawable' => 'Cayma hakkı var',
    ],
    'services_included' => ':amount (ara toplama dâhildir)',
    'notice' => [
        'exempt' => 'Satır :lines: Tüketicinin istekleri ve kişisel ihtiyaçları doğrultusunda ölçüye özel hazırlandığı için bu ürün cayma hakkı kapsamı dışındadır. Ayıplı mal hâlinde yasal haklarınız saklıdır.',
        'standard' => 'Satır :lines: Teslimden itibaren :days gün içinde gerekçe göstermeden cayma hakkınız vardır.',
        'standard_no_days' => 'Satır :lines: Teslimden itibaren yasal süre içinde gerekçe göstermeden cayma hakkınız vardır.',
    ],
    'delivery' => [
        'within' => '{1} Sipariş tarihinden itibaren en geç :days gün içinde teslim edilir.|[2,*] Sipariş tarihinden itibaren en geç :days gün içinde teslim edilir.',
        'exceeds' => '(Bu tarih sipariş tarihinden itibaren :days günü aşıyor; ödeme yapmadan önce lütfen bu süreyi ayrıca değerlendirin.)',
    ],
];
