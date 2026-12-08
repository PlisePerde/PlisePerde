<?php

declare(strict_types=1);

return [
    'errors' => [
        'points_incomplete' => 'Üç nokta ölçümünde bir yönün üç değeri de girilmelidir.',
        'points_disagree' => 'Ölçülen en üç değerin en dar olanı, boy en uzun olanı olmalıdır.',
        'not_measurement_visit' => 'Yalnız ölçüm ziyaretine ölçü girilebilir.',
        'not_in_progress' => 'Ölçü girmek için ziyaretin başlamış olması gerekir.',
        'size_missing' => 'Her satır için en ve boy ölçüsü girilmelidir.',
        'unknown_line' => 'Bu satır siparişin ölçüye özel satırı değildir.',
        'out_of_limits' => 'Ekibin ölçüsü ürünün ölçü sınırlarının dışında; kaydedilemez.',
        'cannot_reprice' => 'Bu satırın fiyatı yeniden hesaplanamadı (sepet kaynağı yok).',
        'production_started' => 'Bu satırın üretimi başladığı için ölçü değiştirilemez.',
        'stock_missing' => 'Yeni ölçü için gereken malzeme stokta yok.',
    ],
    'mail' => [
        'subject' => ':number numaralı siparişinizin ölçüleri güncellendi',
        'heading' => 'Ölçüleriniz güncellendi',
        'body' => ':number numaralı siparişinizde ekibimizin yerinde aldığı ölçü esas alındı. Güncellenen ölçüler aşağıdadır.',
        'up' => 'Sipariş tutarınız :amount arttı. Farkın ödenmesi için ekibimiz sizinle iletişime geçecek.',
        'down' => 'Sipariş tutarınız :amount azaldı. Farkın iadesi için ekibimiz sizinle iletişime geçecek.',
        'same' => 'Sipariş tutarınızda değişiklik olmadı.',
    ],
    'task' => [
        'three_points' => 'Üç Nokta Ölçümü (isteğe bağlı)',
        'three_points_hint' => 'Üçü de girilince en alanına en dar, boy alanına en uzun değer yazılır.',
        'points' => ['wt' => 'Üst En', 'wm' => 'Orta En', 'wb' => 'Alt En', 'hl' => 'Sol Boy', 'hc' => 'Orta Boy', 'hr' => 'Sağ Boy'],
        'action' => 'Ölçüleri Gir',
        'customer_size' => 'Müşterinin verdiği ölçü: :width × :height mm',
        'width' => 'Ölçülen En',
        'height' => 'Ölçülen Boy',
    ],
];
