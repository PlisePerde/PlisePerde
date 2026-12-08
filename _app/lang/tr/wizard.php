<?php

declare(strict_types=1);

/*
| The product wizard's own words.
*/
return [
    'variant' => 'Seçenek',
    'noscript' => 'Ölçüye özel yapılandırma için tarayıcınızda JavaScript açık olmalıdır.',
    'network' => 'Bağlantı kurulamadı; fiyat güncellenemedi. Yeniden deniyoruz.',
    'edit_notice' => 'Sepetinizdeki bir satırı düzenliyorsunuz. Kaydettiğinizde eski satırın yerini yenisi alır.',
    'edit_gone' => 'Düzenlemek istediğiniz satır sepetinizde yok.',
    'update_line' => 'Satırı Güncelle',
    'line_updated' => 'Sepetteki satır güncellendi.',
    'product_gone' => 'Bu ürün artık satışta değil.',
    'fabric_gone' => 'Seçtiğiniz kumaş artık satışta değil.',
    'choice_gone' => 'Bağlantıdaki bir seçim artık sunulmuyor.',
    'guide_open' => 'Nasıl ölçerim?',
    'sold_out' => 'Tükendi',
    'invalid_number' => 'Geçerli bir ölçü girin (ör. 120 veya 120,5).',
    'length_range' => 'Bu ölçü :min–:max :unit arasında olmalı.',
    'area_limit' => 'Bu seçimlerle alan en fazla :area m² olabilir.',
    'value_limits' => ':option için ölçü: en :min_width–:max_width cm, boy :min_height–:max_height cm.',
    'percent_on' => '+%:percent',
    'percent_off' => '−%:percent',
    'size_value' => ':width × :height cm',
    'not_chosen' => 'Seçilmedi',
    'reason' => [
        'excludes' => ':other seçiliyken kullanılamaz.',
        'requires' => ':other seçiliyken kullanılamaz.',
        'dimension_min' => ['width' => ':option en az :value en gerektirir.', 'height' => ':option en az :value boy gerektirir.', 'area' => ':option en az :value alan gerektirir.'],
        'dimension_max' => ['width' => ':option en fazla :value en ile yapılır.', 'height' => ':option en fazla :value boy ile yapılır.', 'area' => ':option en fazla :value alan ile yapılır.'],
    ],
    'detail' => [
        'title' => 'Fiyat Detayı',
        'base' => 'Temel Fiyat',
        'option' => 'Seçenek Farkı',
        'dealer_discount' => 'Bayi İndirimi',
        'campaign' => 'Kampanya İndirimi',
        'retail_price' => 'Liste Fiyatı',
    ],
];
