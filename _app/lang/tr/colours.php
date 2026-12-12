<?php

declare(strict_types=1);

/**
 * Colours and colour series: the admin screens and the words the product page prints.
 */
return [
    'title' => 'Renkler',
    'fields' => [
        'name' => 'Renk Adı',
        'code' => 'Kod',
        'hex' => 'Renk Kodu',
        'family' => 'Renk Ailesi',
        'family_hint' => 'Kategori sayfasındaki renk filtresi bu aileye göre süzer.',
        'active' => 'Etkin',
        'used' => 'Ürün Sayısı',
        'colours' => 'Renkler',
        'colours_hint' => 'İsteğe bağlıdır. İlk renk ana renktir. Boş bırakılırsa renk bilgisi hiçbir yerde gösterilmez.',
        'series' => 'Renk Serisi',
        'series_hint' => 'Aynı ürünün başka renkleriyle aynı seriye ekleyin; arama motorları sayfaları tek ürün ailesi olarak tanır.',
    ],
    'series' => [
        'title' => 'Renk Serileri',
        'name' => 'Seri Adı',
        'name_hint' => 'Renk adı içermeyen genel ürün adı. Bir dilde ad yoksa o dilde seri bildirilmez.',
        'description' => 'Seri Açıklaması',
        'members' => 'Seri Üyeleri',
        'products' => 'Ürünler',
        'products_hint' => 'Her ürün en çok bir seride bulunur. Üyenin kendi rengi olmalı ve renkler birbirinden farklı olmalıdır.',
        'count' => 'Üye Sayısı',
        'taken' => 'Seçilen ürünlerden biri başka bir renk serisinde.',
    ],
    'product' => [
        'colour' => 'Kumaş Rengi',
        'material' => 'Malzeme',
        'material_hint' => 'Yalnız gerçek malzeme bilgisini yazın. Boş bırakılırsa hiçbir yerde gösterilmez.',
        'gtin' => 'Barkod (GTIN)',
        'gtin_hint' => 'Üründe gerçek barkod varsa yazın: 8, 12, 13 veya 14 rakam.',
        'mpn' => 'Üretici Parça Kodu (MPN)',
        'mpn_hint' => 'Yalnız üreticinin verdiği gerçek parça kodunu yazın; mağazanın stok kodunu yazmayın.',
        'shipping_fee_unit' => 'Kargo ücreti (1 adet): :amount',
        'shipping_free_unit' => 'Bu ürün ücretsiz kargo ile gönderilir.',
        'shipping_fee' => 'Kargo ücreti (:size, 1 adet): :amount',
        'shipping_free' => 'Bu ürün :size ölçüsünde ücretsiz kargo ile gönderilir.',
    ],
];
