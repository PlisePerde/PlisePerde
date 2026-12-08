<?php

declare(strict_types=1);

/*
| The home page slider (spec 065 D): the storefront words, the default slides and the editor fields.
*/

return [
    'label' => 'Öne Çıkanlar',
    'controls' => 'Slayt Denetimleri',
    'default' => [
        'headline' => 'Her Pencereye Tam Ölçü',
        'intro_text' => 'Eni ve boyu siz verin; perdeniz ölçünüze göre kesilip hazırlansın.',
    ],
    'admin' => [
        'block' => 'Slayt Gösterisi',
        'autoplay' => 'Otomatik Dönüş',
        'autoplay_help' => 'Ziyaretçi üzerine geldiğinde, dokunduğunda veya durdurduğunda bekler. Hareket azaltma tercihinde dönmez.',
        'interval' => 'Slayt Süresi',
        'seconds' => 'sn',
        'slides' => 'Slaytlar',
        'slides_help' => 'En çok :max slayt. İlk açık slaydın başlığı sayfanın ana başlığıdır. Başlıkta {marka} yazan yer sitede sloganınızla, slogan boşsa marka adınızla görünür.',
        'add' => 'Slayt Ekle',
        'enabled' => 'Sitede Göster',
        'eyebrow' => 'Üst Başlık',
        'title' => 'Başlık',
        'text' => 'Metin',
        'pictures' => 'Görseller',
        'desktop_image' => 'Masaüstü Görseli',
        'desktop_image_help' => 'Önerilen oran 3:2 (ör. 1600 × 1067). Görsel yoksa çizgili zemin gösterilir.',
        'mobile_image' => 'Mobil Görsel',
        'mobile_image_help' => 'Önerilen oran 1:1 (ör. 960 × 960). Boşsa masaüstü görseli kırpılır.',
        'image_alt' => 'Görsel Alt Metni',
        'image_alt_help' => 'Görselde ne olduğunu bu dilde bir cümleyle yazın; ekran okuyucular okur.',
        'buttons' => ['primary' => 'Birinci Düğme', 'secondary' => 'İkinci Düğme'],
        'button_label' => 'Düğme Metni',
        'button_url' => 'Düğme Bağlantısı',
        'untitled' => 'Yeni Slayt',
        'off_label' => ':title (Kapalı)',
        'defaults_help' => 'Slayt gösterisi yoksa seçilen dilin en üstüne, diğer varsayılan bölümler sonuna eklenir. Yayınla düğmesine basmadan sitede hiçbir şey değişmez.',
        'upload' => [
            'title' => 'Görsel Yükle',
            'file' => 'Görsel Dosyası',
            'name' => 'Görsel Adı',
            'name_help' => 'Görseli anlatan bir ad (ör. salon-plise-perde). Dosya adı olur. Küçük kopyalar hazırlanınca sitede görünür.',
            'duplicate' => 'Bu görsel kitaplıkta zaten vardı ve o kayıt seçildi: :file',
        ],
    ],
];
