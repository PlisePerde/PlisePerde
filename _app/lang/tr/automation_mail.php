<?php

declare(strict_types=1);

return [
    'bank_transfer_reminder' => [
        'subject' => 'Havale ödemeniz bekleniyor, :number',
        'heading' => 'Havale ödemeniz bekleniyor',
        'body' => 'Sipariş :number için havale ödemeniz henüz bize ulaşmadı. Siparişinizin ayrılmış kalması için ödemeyi son ödeme zamanına kadar yapmanız gerekir.',
        'note' => 'Ödemeyi yaptıysanız bu iletiyi dikkate almayın; hesabımıza ulaştığında siparişiniz üretime alınır.',
    ],
    'payment_confirmed' => [
        'subject' => 'Ödemeniz onaylandı, :number',
        'heading' => 'Ödemeniz onaylandı',
        'body' => 'Sipariş :number için :amount tutarındaki ödemeniz onaylandı. Siparişiniz hazırlanmak üzere sıraya alındı.',
    ],
];
