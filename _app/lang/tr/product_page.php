<?php

declare(strict_types=1);

return [
    'badge' => ['made_to_measure' => 'Ölçüye Özel', 'made_to_measure_hint' => 'Pencerenizin ölçüsüne göre üretilir; ölçüye özel ürünlerde cayma hakkı kullanılamaz.', 'new' => 'Yeni'],
    'sku' => 'Stok Kodu',
    'tabs' => [
        'label' => 'Ürün Bilgileri',
        'description' => 'Açıklama',
        'specs' => 'Özellikler',
        'description_heading' => ':name Hakkında',
        'specs_heading' => ':name Teknik Özellikleri',
        'reviews' => 'Değerlendirmeler',
        'questions' => 'Sorular',
    ],
    'shell' => [
        'open_menu' => 'Menüyü Aç',
        'menu' => 'Menü',
        'whatsapp' => 'WhatsApp ile Yazın',
    ],
    'warranty' => [
        'title' => 'Garanti',
        'months' => '{1} :count ay|[2,*] :count ay',
        'unit' => '{1} ay|[2,*] ay',
        'components' => ['motor' => 'Motor', 'mechanism' => 'Mekanizma', 'fabric' => 'Kumaş', 'profile' => 'Profil'],
    ],
    // The short names the page prints for two of the facts; the long names above stay in the mirrors and the panel.
    'facts_short' => [
        'hs_code' => 'GTİP',
        'gtin' => 'GTİN',
        'mpn' => 'MPN',
    ],
    'facts' => [
        'origin' => 'Menşe',
        'material' => 'Malzeme',
        'availability' => 'Stok',
        'warranty' => 'Garanti',
        'weight' => 'Paket Ağırlığı',
        'package' => 'Paket Ölçüsü',
        'hs_code' => 'GTİP Kodu',
        'tags' => 'Etiketler',
        'at_size' => '(:size ölçüsünde)',
        'gtin' => 'Barkod Numarası (GTIN/EAN)',
        'mpn' => 'Üretici Parça Kodu (MPN)',
        'in_stock' => 'Var',
        'low_stock' => 'Sınırlı Stok',
        'out_of_stock' => 'Stokta Yok',
        'rating' => ':average (:count değerlendirme)',
        'rating_count' => '(:count değerlendirme)',
        'rating_photos' => 'Fotoğraflı değerlendirmeler var',
        'rating_label' => 'Müşteri Puanı',
    ],
    'dispatch' => [
        'text' => 'Bugün sipariş verirseniz :date kargoya teslim edilir.',
        'load' => 'Üretim yoğunluğu: :state',
        'states' => ['low' => 'Düşük', 'busy' => 'Yüksek', 'overloaded' => 'Çok yüksek; gecikme olabilir'],
    ],
];
