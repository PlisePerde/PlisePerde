<?php

declare(strict_types=1);

return [
    'title' => 'Banka Hareketleri', 'model' => 'Banka Hareketi',
    'booked_on' => 'İşlem Tarihi', 'amount' => 'Tutar', 'description' => 'Açıklama', 'payer' => 'Gönderen', 'suggestion' => 'Aday Sipariş',
    'statuses' => ['open' => 'Bekliyor', 'matched' => 'Eşleşti', 'dismissed' => 'Ayrıldı'],
    'strengths' => ['reference_amount' => 'sipariş numarası ve tutar uyuyor', 'reference' => 'sipariş numarası uyuyor, tutar farklı', 'amount' => 'yalnız tutar uyuyor'],
    'import_help' => 'Bankanın CSV veya Excel dökümü. Başlık satırında şu sütunlar olmalıdır: :required. İsteğe bağlı sütun: :optional. Çıkan paralar alınmaz.',
    'approve' => 'Onayla', 'approve_help' => 'Seçilen havale bu hareketin tutarı ve tarihiyle onaylanır. Tutar sipariş tutarından azsa onaylanmaz; o durumda Havale kontrol ekranını kullanın.',
    'dismiss' => 'Kuyruktan Ayır', 'dismiss_help' => 'Hareket hiçbir siparişe bağlanmaz ve bekleyenlerden çıkar.',
    'approved' => 'Havale onaylandı', 'dismissed' => 'Hareket ayrıldı', 'refused' => 'İşlem yapılmadı: kayıt bu sırada değişmiş veya tutar yetmiyor.',
    'empty' => 'Bekleyen Banka Hareketi Yok',
];
