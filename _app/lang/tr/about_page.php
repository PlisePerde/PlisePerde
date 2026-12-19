<?php

declare(strict_types=1);

/** The About page (ADR-0854): the words around the facts that App\Services\Store\AboutSheet reads from the settings and the catalogue. */
return [
    'statement' => 'Her pencere farklı. Her perde ona göre.',
    'lead' => 'Fiyat siparişten önce ekranda, kumaş karardan önce elinizde.',
    'years' => ':count yıldır ölçüye özel üretim',
    'figures' => [
        'models' => 'Plise Perde Modeli',
        'colours' => 'Kumaş Rengi',
        'provinces' => 'Kapıda Hizmet Verilen İl',
        'reviews' => 'Müşteri Yorumu',
    ],
    'sheet' => [
        'brand' => 'Marka',
        'company' => 'Ticari Unvan',
        'founded' => 'Kuruluş Yılı',
        'address' => 'Mağaza Adresi',
        'phone' => 'Telefon',
        'email' => 'E-posta',
        'author' => 'Rehber Yazarı',
    ],
    'promises' => [
        'measure' => ['title' => 'Ölçü Sorumluluğu', 'text' => 'Ölçüyü nasıl alacağınız ve ölçü sorumluluğunun kimde olduğu açıkça yazılıdır.'],
        'delivery' => ['title' => 'Teslimat Koşulları', 'text' => 'Üretim süresi ile kargo koşulları önceden okunur. Atölyede yer varsa {order_cutoff} öncesi onay o günün planına girer.'],
        'return' => ['title' => 'İade ve Cayma', 'text' => 'Ölçüye özel üründe cayma hakkının sınırı ve iade yolu açıkça yazılıdır.'],
        'warranty' => ['title' => 'Garanti', 'text' => 'Garanti kapsamı ve başvuru adımları ayrı bir metinde anlatılır.'],
        'privacy' => ['title' => 'Kişisel Veriler', 'text' => 'Verilerin neden ve nasıl işlendiği aydınlatma metninde yazılıdır.'],
        'seller' => ['title' => 'Satıcı Bilgileri', 'text' => 'Satıcının unvanı ve iletişim bilgileri herkese açık yayımlanır.'],
    ],
    'figures_title' => 'Rakamlarla Plise Perde',
    'sheet_title' => 'Firma Künyesi',
    'steps_title' => 'Ölçüden Pencereye',
    'steps_intro' => 'Üç adım, tek sorumlu: ölçü, kumaş, montaj.',
    'promises_title' => 'Güvence ve Şeffaflık',
    'promises_intro' => 'Her sözün yazılı metni, sipariş vermeden önce açılıp okunur.',
    'visit_title' => 'Mağazaya Uğrayın',
    'visit_text' => 'Kumaşları yerinde görün, ölçünüzü yüz yüze konuşun.',
    'visit_appointment' => 'Randevu Alın',
    'visit_whatsapp' => 'WhatsApp\'tan Yazın',
    'visit_directions' => 'Yol Tarifi',
    'visit_hours' => 'Çalışma Saatleri',
    'visit_address' => 'Adres',
];
