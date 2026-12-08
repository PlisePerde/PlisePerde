<?php

declare(strict_types=1);

return [
    'hint_included' => 'KDV dâhil tutar girilir (Vergi ayarı açık); net tutar, ürünün ana ülkedeki KDV oranıyla bu tutarın içinden ayrılır.',
    'hint_excluded' => 'KDV hariç tutar girilir (Vergi ayarı kapalı); vitrindeki KDV dâhil fiyat bölgenin vergi kuralından hesaplanır.',
    'below_zero' => 'Bu ek ücretle ":product" ürününde liste fiyatı sıfırın altına düşebilir; indirim tutarını azaltın.',
    'below_zero_here' => 'Bu ek ücretle ürünün liste fiyatı sıfırın altına düşebilir; indirim tutarını azaltın.',
    'no_percent_override' => 'Yüzde ek ücretinde ürüne özel tutar girilemez; oran seçenek değerinden gelir.',
    'net_only' => 'KDV hariç tutar girilir.',
    'confirm_heading' => 'Fiyat Girişi Biçimi Değişiyor',
    'confirm_description' => 'Kayıtlı tutarlar değiştirilmez; yalnız anlamları değişir. Açıkken kayıtlı her tutar KDV dâhil, kapalıyken KDV hariç sayılır. Otomatik toplu çevirme yapılmaz. Devam etmek istiyor musunuz?',
    'confirm_action' => 'Anlamı Değiştir',
    'missing_home_rates' => 'KDV dâhil fiyat girişi açılamaz: ana ülke bölgesinde geçerli KDV kuralı olmayan vergi sınıfları: :classes.',
    'no_home_zone' => 'KDV dâhil fiyat girişi açılamaz: ana ülkenin satış bölgesi etkin değil veya KDV modu belirlenmedi.',
];
