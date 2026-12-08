<?php

declare(strict_types=1);

return [
    'mail' => [
        'failed' => 'Yedekleme başarısız: :type',
        'unhealthy' => 'Yedek sağlık kontrolü sorun buldu',
    ],
    'page' => [
        'title' => 'Yedekler',
        'type' => 'Tür',
        'types' => [
            'db' => 'Veritabanı',
            'files' => 'Dosyalar',
            'full' => 'Tam',
        ],
        'last_backup' => 'Son Yedek',
        'age_hours' => 'Yaş (Saat)',
        'size' => 'Boyut',
        'destination' => 'Hedef',
        'status' => 'Durum',
        'healthy' => 'Sağlıklı',
        'problem' => 'Sorunlu',
        'none' => 'Yedek Yok',
        'issues' => 'Sorunlar',
        'warnings' => 'Uyarılar',
        'run' => 'Şimdi Yedekle: :type',
        'confirm' => 'Bu yedek kuyruğa alınacak. Devam edilsin mi?',
        'started' => 'Yedekleme kuyruğa alındı.',
        'password_missing' => 'Yedek arşiv şifresi girilmemiş; şifresiz yedek alınmaz. Önce Ayarlar > Yedekleme sayfasında bir şifre belirleyin.',
        'help' => 'Arşivler şifrelidir ve panelden indirilemez; geri yükleme komut satırından yapılır.',
    ],
    'health' => [
        'offsite_missing' => 'Yalnız yerel hedef tanımlı; sunucu dışında bir hedef gerekli.',
        'restore_stale' => 'Son :days günde başarılı bir geri yükleme provası yok.',
        'drive_off' => 'Google Drive kopyası kapalı (Ayarlar > Yedekleme).',
        'drive_unconfigured' => 'Google Drive kopyası yapılandırılmamış: Ayarlar > Yedekleme sayfasında klasör kimliğini ve hesap anahtarını girin.',
        'drive_last_upload' => 'son yükleme :at',
        'drive_no_upload' => 'henüz yükleme yok',
        'stale' => 'en yeni arşiv :hours saat önceki (sınır :limit saat)',
        'size' => 'en yeni arşiv son ortalamadan %:deviation sapıyor',
        'quota' => 'arşivler kotanın %:percent kadarını kullanıyor',
    ],
];
