<?php

declare(strict_types=1);

/**
 * Addresses in the admin panel: slug rules, short campaign links, the address report and the admin path (Turkish only, Q-29).
 */
return [
    'slug' => [
        'reserved' => '":slug" adresi sistem için ayrılmış. Başka bir adres yazın.',
        'taken' => '":slug" adresi kullanımda: :type ":name". Başka bir adres yazın.',
        'redirected' => '":slug" eski bir adres ve :target adresine yönlendiriliyor. Kullanmak için önce yönlendirmeyi silin.',
        'format' => 'Adres en fazla :max karakter olabilir; yalnız rakamdan veya kayıt kimliği biçiminden oluşamaz.',
    ],
    'redirect' => [
        'live_source' => 'Bu adres yayındaki bir içeriğe ait; yönlendirme hiç çalışmaz. Önce içeriğin adresini değiştirin.',
    ],
    'short_link' => [
        'label' => 'Kısa Bağlantı',
        'title' => 'Kısa Bağlantılar',
        'locale' => 'Dil',
        'slug' => 'Kısa Adres',
        'slug_help' => 'Kök adreste açılır, ör. kampanya-kasim. Ürün, kategori veya sayfa adresiyle aynı olamaz.',
        'address' => 'Adres',
        'target' => 'Hedef',
        'target_help' => 'Bu sitenin bir adresi, UTM parametreleriyle yazılabilir, ör. /kargo/?utm_source=bulten',
        'clicks' => 'Tıklama',
        'last_click' => 'Son Tıklama',
        'expires_at' => 'Bitiş Zamanı',
        'expires_at_help' => 'Boş bırakılırsa bağlantı süresiz açık kalır. Süre dolunca adres "artık yok" (410) yanıtı verir.',
        'bad_target' => 'Hedef bu sitenin bir adresi olmalı: "/" ile başlar, başka bir site yazılamaz ve bağlantının kendisine dönemez.',
    ],
    'report' => [
        'title' => 'Adres Raporu',
        'type' => 'Sorun',
        'locale' => 'Dil',
        'address' => 'Adres',
        'holder' => 'Bulunduğu Yer',
        'detail' => 'Açıklama',
        'empty' => 'Adreslerde sorun yok.',
        'types' => ['broken_link' => 'Kırık Bağlantı', 'reserved' => 'Rezerve Ad', 'moved_link' => 'Eski Adrese Bağlantı', 'gone_link' => 'Kaldırılmış Adrese Bağlantı'],
        'reserved' => 'Bu ad artık sistem için ayrılmış. İçeriğin adresini değiştirin.',
        'moved' => 'Adres taşındı. Yeni adres: :target',
        'gone' => 'Bu adres kalıcı olarak kaldırıldı.',
        'banner' => 'Kampanya Alanı',
        'menu' => 'Menü',
    ],
    'types' => [
        'product' => 'Ürün',
        'category' => 'Kategori',
        'page' => 'Sayfa',
        'post' => 'Blog Yazısı',
        'short_link' => 'Kısa Bağlantı',
        'system' => 'Sistem Adresi',
    ],
];
