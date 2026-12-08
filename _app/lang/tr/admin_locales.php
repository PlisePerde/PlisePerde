<?php

declare(strict_types=1);

/**
 * The languages screen of the admin panel (/admin/locale/).
 */
return [
    'plural' => 'Diller',
    'code' => 'Dil Kodu',
    'code_help' => 'Adres ön eki ve lang klasörünün adı; örneğin it. Kaydedildikten sonra değişmez.',
    'language_tag' => 'Dil Etiketi',
    'language_tag_help' => 'hreflang ve sayfa dili için; örneğin it-IT.',
    'name' => 'Dil Adı',
    'name_help' => 'Dilin kendi dilindeki adı; örneğin Italiano.',
    'sort_order' => 'Sıra',
    'default' => 'Varsayılan',
    'active' => 'Etkin',
    'activate' => 'Etkinleştir',
    'activate_confirm' => 'Dil vitrinde, site haritasında ve hreflang bağlantılarında görünür. Önce hazırlık denetimi çalışır.',
    'activated' => 'Dil etkinleştirildi',
    'make_default' => 'Varsayılan Yap',
    'make_default_heading' => ':name Dilini Varsayılan Yap',
    'make_default_confirm' => 'Varsayılan dil adres öneksiz sunulur; bu dil varsayılan olunca mağazanın tüm adresleri değişir, eski varsayılan dil önekli adrese geçer. Arama motorlarında adresler yeniden taranır; sunucudaki yönlendirme önbelleği de yenilenmelidir.',
    'made_default' => 'Varsayılan dil değişti',
    'made_default_body' => 'Yönlendirme önbelleğini yenileyin ve eski adreslerin yönlendirmelerini gözden geçirin.',
    'deactivate' => 'Pasifleştir',
    'deactivate_confirm' => 'Bu dilin adresleri 404 döner; site haritası ve hreflang bağlantılarından çıkar. İçerik silinmez.',
    'deactivated' => 'Dil kapatıldı',
    'refused' => [
        'not_ready' => 'Dil henüz hazır değil; eksikleri giderip yeniden deneyin',
        'default_language' => 'Varsayılan dil kapatılamaz',
    ],
    'more_problems' => 've :count sorun daha',
    'review' => [
        'ready' => 'Bu Dilde Yayında',
        'ready_help' => 'Kapalıyken ürün veya kategori bu dilde 404 döner; listelerde, aramada, site haritasında ve beslemelerde görünmez.',
        'source_changed' => 'Türkçe kaynak metin değişti; bu çeviriyi gözden geçirip yeniden kaydedin. Yayındaki metin yayında kalır.',
        'draft' => 'Yapay Zekâ Taslağı',
        'draft_help' => 'Taslak vitrinde görünmez. Düzenleyip onaylayınca açıklamanın yerine geçer; boşaltılırsa silinir.',
        'approve' => 'Taslağı Onayla ve Açıklamaya Aktar',
        'approve_help' => 'Onaydan önce metni anadil düzeyinde okuyun; Türkçe metinde yazım denetimi kontrol listesinin 15 maddesini uygulayın.',
    ],
    'coverage' => [
        'column' => 'Dil Durumu',
        'missing' => 'Eksik: :languages',
        'outdated' => 'Gözden geçirilecek: :languages',
        'tab_missing' => 'Eksik',
        'tab_outdated' => 'Gözden Geçir',
    ],
];
