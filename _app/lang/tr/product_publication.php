<?php

declare(strict_types=1);

return [
    'title' => 'Ürün Yayımlanamıyor',
    'condition' => 'Yayın Koşulu :number: :reason',
    'reasons' => [
        'default_name_missing' => 'Ana dilde ürün adı boş.',
        'default_slug_missing' => 'Ana dilde ürün adresi üretilemiyor; adresi elle yazın.',
        'default_description_missing' => 'Ana dilde ürün açıklaması boş.',
        'strategy_invalid' => 'Fiyat stratejisi ürün türüne uymuyor.',
        'no_active_variant' => 'Fiyatı olan etkin bir varyant yok.',
        'square_metre_price' => 'Her etkin varyantın metrekare fiyatı sıfırdan büyük olmalıdır.',
        'fixed_price' => 'Sabit fiyat sıfır veya daha büyük olmalıdır.',
        'no_price_table' => 'Yürürlükte bir fiyat tablosu atanmamış. Tabloyu Fiyat Tabloları ekranından içe aktarıp etkinleştirin.',
        'price_table_inactive' => '":table" fiyat tablosu yürürlükte değil.',
        'price_table_gaps' => '":table" fiyat tablosunda boş hücre var.',
        'group_without_value' => '":group" grubunda etkin değer yok.',
        'group_without_default' => '":group" grubunda geçerli bir varsayılan değer seçilmemiş.',
        'sizes_missing' => 'Ölçü sınırları veya varsayılan ölçü eksik.',
        'default_outside_limits' => 'Varsayılan ölçü, ölçü sınırlarının dışında.',
        'default_breaks_rule' => 'Varsayılan seçim kurallara uymuyor: :rule',
        'limits_exceed_table' => 'En büyük ölçü sınırı ":table" tablosunun son basamağını (:width × :height mm) aşıyor.',
        'recipe_unchecked' => 'Geçerli bir varsayılan seçim olmadığı için reçete denetlenemedi.',
        'recipe_unresolved' => ':variant varyantı için reçete çözülemiyor. Etkin reçeteyi ve seçeneklerin malzeme eşlemelerini denetleyin.',
        'category_missing' => 'Ürün en az bir kategoriye bağlanmalıdır.',
        'primary_category_missing' => 'Birincil kategori seçilmemiş.',
        'photo_missing' => 'Ürünün kendi fotoğrafı yok.',
        'packaging_missing' => 'Ambalaj bilgisi (kesit ve ağırlık) girilmemiş; sepette kargo teklifi çıkarılamaz.',
        'variant_package_missing' => 'Etkin varyantlardan birinin paket ölçüleri veya ağırlığı girilmemiş; sepette kargo teklifi çıkarılamaz.',
        'package_allowance_missing' => 'Paket payı yok. Ürün formundaki Paket Payı alanını veya Kargo ayarlarındaki Paket Payı değerini doldurun.',
    ],
    'primary_category_unavailable' => 'Birincil kategori ":category" yayında değil. Vitrin yol izinde kategori gösterilmiyor.',
    'primary_category_fallback' => 'Birincil kategori ":category" yayında değil. Vitrin yol izi ":fallback" kategorisini gösteriyor.',
    'restore_forbidden' => 'Arşivden çıkarmak için ürün geri yükleme yetkisi gerekir.',
    'restore_to_draft_only' => 'Arşivdeki ürün yalnız taslağa alınabilir.',
];
