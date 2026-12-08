<?php

declare(strict_types=1);

return [
    'record' => 'Kanıtla İzin Kaydet',
    'record_help' => 'Müşterinin yazılı veya kayıtlı onayı olmadan izin kaydedilemez. Kanıt dosyası kayıtla birlikte saklanır.',
    'channel' => 'Kanal',
    'evidence' => 'Kanıt Dosyası',
    'evidence_hint' => 'İmzalı form, e-posta çıktısı veya görüşme kaydı özeti (PDF, PNG, JPG).',
    'note' => 'Onayın Nasıl Alındığı',
    'recorded' => 'İzin kaydedildi',
    'errors' => [
        'channel' => 'Bu kanal için izin kaydedilemez.',
        'evidence_missing' => 'Kanıt dosyası bulunamadı.',
        'no_address' => 'Müşterinin bu kanal için geçerli bir adresi veya numarası yok.',
        'no_published_text' => 'Yayımlanmış bir ticari ileti onay metni yok; izin kaydedilemez.',
    ],
];
