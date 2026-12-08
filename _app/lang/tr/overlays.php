<?php

declare(strict_types=1);

// Overlays and status components: tooltip, toggletip, popover, progress, steps, loading, tag, avatar, tree and structured list.
return [
    'toggletip' => ['label' => 'Daha Fazla Bilgi'],
    'popover' => ['close' => 'Kapat'],
    'tag' => ['remove' => ':label etiketini kaldır'],
    'progress' => [
        'percent' => '%:value',
        'state' => ['success' => 'Tamamlandı', 'error' => 'Başarısız'],
    ],
    'steps' => [
        'complete' => 'Tamamlandı',
        'current' => 'Geçerli Adım',
        'incomplete' => 'Tamamlanmadı',
        'invalid' => 'Geçersiz',
        'disabled' => 'Devre Dışı',
    ],
    'loading' => ['active' => 'Yükleniyor', 'finished' => 'Tamamlandı', 'error' => 'Bir sorun oluştu', 'spinner' => 'Yükleniyor'],
    'avatar' => [
        'status' => ['online' => 'Çevrimiçi', 'away' => 'Uzakta', 'busy' => 'Meşgul', 'offline' => 'Çevrimdışı'],
        'more' => '+:count kişi daha',
        'group' => 'Avatar Grubu',
    ],
    'structured' => ['select_row' => ':row satırını seç', 'select' => 'Seç'],
];
