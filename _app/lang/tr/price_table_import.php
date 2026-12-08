<?php

declare(strict_types=1);

return [
    'file' => 'Excel veya CSV Dosyası',
    'file_hint' => 'Liste (en_mm, boy_mm, tutar) veya ızgara (ilk satırda enler, ilk sütunda boylar). Dosya yüklenirse aşağıdaki yapıştırma alanı kullanılmaz.',
    'template' => 'Şablon İndir',
    'previous' => 'Yürürlükteki Tutar',
    'change' => 'Değişiklik',
    'changes' => [
        'new' => 'Yeni',
        'up' => 'Artış',
        'down' => 'İndirim',
        'same' => 'Aynı',
    ],
    'queued' => ':file sıraya alındı. Taslak hazır olduğunda bildirim alacaksınız.',
    'imported' => ':file dosyasından taslak fiyat tablosu oluşturuldu.',
    'rejected_file' => ':file içe aktarılamadı.',
    'reading' => 'Dosya okunuyor. Önizleme hazır olduğunda burada görünür.',
    'diff_summary' => 'Yürürlükteki sürüme göre: :changed hücre değişiyor, :added yeni, :removed kaldırılıyor.',
    'problems' => [
        'missing_cell' => 'Eksik hücre: :width × :height mm',
        'descending_step' => 'Basamaklar yalnız artarak yazılmalı',
        'does_not_cover' => 'Tablo, yayındaki ürünün en büyük ölçüsünü kapsamıyor',
        'unreadable_file' => 'Dosya okunamadı; yalnız .xlsx veya .csv kabul edilir.',
        'failed' => 'Dosya süresi içinde okunamadı. Dosyayı küçültüp yeniden yükleyin.',
        'too_many_rows' => 'Dosyadaki satır sayısı izin verilen sınırı aşıyor.',
    ],
];
