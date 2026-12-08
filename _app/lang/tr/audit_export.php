<?php

declare(strict_types=1);

return [
    'action' => 'Dışa Aktar',
    'hint' => 'Listedeki süzgeçlere uyan en yeni kayıtlar (en çok :max) CSV dosyası olarak iner. Dosya kişisel veri içerebilir. Dışa aktarmanız denetim kaydına yazılır.',
    'columns' => ['id' => 'Kayıt', 'at' => 'Zaman', 'log' => 'Grup', 'event' => 'Olay', 'description' => 'Açıklama', 'actor' => 'Yapan', 'subject' => 'İlgili Kayıt', 'changes' => 'Değişiklikler', 'properties' => 'Ayrıntılar'],
];
