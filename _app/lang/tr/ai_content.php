<?php

declare(strict_types=1);

/*
| AI content screen.
*/

return [
    'title' => 'Yapay Zekâ İçeriği',
    'fields' => [
        'type' => 'İçerik Türü',
        'locale' => 'Dil',
        'target' => 'Hedef Kayıt',
        'topic' => 'Konu (Başlık Olur)',
        'instruction' => 'Yönerge',
        'instruction_help' => 'Müşteri adı, adres, e-posta, telefon veya sipariş bilgisi yazmayın. Tanınan kişisel veri içeren istek sağlayıcıya gönderilmeden reddedilir; her biçim tanınamayacağı için metni göndermeden önce siz de denetleyin.',
    ],
    'types' => [
        'product_description' => 'Ürün Açıklaması',
        'category_text' => 'Kategori Metni',
        'faq' => 'SSS (Taslak Sayfa)',
        'guide' => 'Rehber (Taslak Sayfa)',
        'blog_draft' => 'Blog Yazısı (Taslak)',
        'legal_draft' => 'Yasal Metin (Taslak Sürüm)',
        'alt_text' => 'Görsel Alt Metni',
    ],
    'generate' => 'Üret',
    'apply' => 'Uygula',
    'apply_confirm' => 'Metin her zaman taslak olarak kaydedilir; vitrinde ancak gözden geçirilip onaylanınca görünür.',
    'preview' => 'Önizleme',
    'preview_help' => 'Metni düzenleyebilirsiniz. Uygula düğmesine basılana kadar hiçbir alan değişmez.',
    'facts_heading' => 'Katalogdaki Değerler',
    'conflicts_heading' => 'Katalogla çelişen ifadeler (düzeltilene kadar Uygula kapalı)',
    'notes_heading' => 'Katalogda Karşılığı Doğrulanamayan Değerler',
    'kinds' => [
        'price' => 'Fiyat yazılamaz',
        'max_size' => 'En fazla ölçü katalogla uyuşmuyor',
        'min_size' => 'En az ölçü katalogla uyuşmuyor',
        'size' => 'Ölçü Değeri',
        'duration' => 'Katalogda Olmayan Süre İfadesi',
        'writing' => 'Yazım Denetimi',
        'truncated' => 'Yanıt Uzunluk Sınırında Kesildi',
    ],
    'legal_warning' => 'Hukukçu onayı olmadan yayımlanamaz.',
    'not_configured' => 'Yapay zekâ sağlayıcısı ayarlanmamış. Entegrasyon ayarlarından sağlayıcı, model ve anahtarı girin.',
    'generated' => 'Metin üretildi. Önizlemeyi kontrol edin.',
    'applied_in_place' => 'Taslak kaydedildi. Ürün veya kategori formundaki dil sekmesinde onaylayınca açıklamanın yerine geçer.',
    'applied_draft' => 'Taslak oluşturuldu. Yayımlamadan önce gözden geçirin.',
    'errors' => [
        'limit_reached' => 'Üretim sınırınız doldu; bir süre sonra yeniden deneyin.',
        'already_running' => 'Süren bir üretiminiz var; bitmesini bekleyin.',
        'not_configured' => 'Yapay zekâ sağlayıcısı ayarlanmamış.',
        'personal_data' => 'Yönergede kişisel veri var; sağlayıcıya gönderilmedi.',
        'provider_failed' => 'Üretim şu an yapılamadı. Yapay zekâ sağlayıcısı yanıt vermedi.',
        'empty_answer' => 'Sağlayıcı boş yanıt verdi.',
        'target_missing' => 'Hedef kayıt bulunamadı.',
        'translation_missing' => 'Bu dilde kayıt yok; önce adı girin.',
        'conflict' => 'Metin katalogla çelişiyor; düzeltin.',
        'already_applied' => 'Bu üretim zaten uygulandı.',
        'topic_required' => 'Konu zorunlu. Lütfen bir konu girin.',
        'forbidden' => 'Bu hedefe yazma yetkiniz yok.',
    ],
];
