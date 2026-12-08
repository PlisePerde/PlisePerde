<?php

declare(strict_types=1);

// Customer e-mails about a package.
return [
    'handed_over' => [
        'subject' => 'Paketiniz kargoya verildi, :number',
        'heading' => 'Paketiniz kargoya verildi',
        'body' => ':number numaralı siparişinizin :tracking takip numaralı paketi kargoya verildi.',
    ],
    'out_for_delivery' => [
        'subject' => 'Paketiniz dağıtıma çıktı, :number',
        'heading' => 'Paketiniz bugün dağıtımda',
        'body' => ':number numaralı siparişinizin :tracking takip numaralı paketi dağıtıma çıktı. Lütfen teslimat adresinde birinin bulunmasını sağlayın.',
    ],
    'delivered' => [
        'subject' => 'Paketiniz teslim edildi, :number',
        'heading' => 'Paketiniz teslim edildi',
        'body' => ':number numaralı siparişinizin :tracking takip numaralı paketi teslim edildi.',
    ],
    'delivery_failed' => [
        'subject' => 'Paketiniz teslim edilemedi, :number',
        'heading' => 'Paketiniz teslim edilemedi',
        'body' => ':number numaralı siparişinizin :tracking takip numaralı paketi teslim edilemedi. Kargo firmasıyla iletişime geçebilir veya bize ulaşabilirsiniz.',
    ],
];
