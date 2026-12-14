<?php

declare(strict_types=1);

/*
| Texts of the Markdown mirrors of the public utility pages (cart, search, sign-in …): id => title and lines; the first line is the
| purpose, the rest are what the visitor can do. Nothing here is per-visitor data (AI-04, AI-08).
*/
return [
    'cart' => [
        'title' => 'Sepet',
        'lines' => [
            'Sepet, ürün sayfasında ölçüsünü girip eklediğiniz ürünleri sipariş öncesinde bir arada gösterir. İçeriği ziyaretçiye özeldir; bu aynada gösterilmez.',
            'Eklediğiniz ürünlerin ölçüsünü, adedini ve fiyatını burada görürsünüz.',
            'Adedi değiştirebilir veya ürünü sepetten çıkarabilirsiniz.',
            'Hazır olduğunuzda ödeme sayfasına geçersiniz.',
        ],
    ],
    'checkout' => [
        'title' => 'Ödeme',
        'lines' => [
            'Ödeme sayfası, sepetteki ürünlerin siparişe dönüştüğü adımdır. Üye olmadan misafir olarak da sipariş verilebilir; sayfada kişisel bilgiler yalnız ziyaretçinin kendi oturumunda görünür.',
            'İletişim ve teslimat adresi bilgilerini girin.',
            'Fatura bilgisini ve ödeme yöntemini seçin.',
            'Yasal onayları kabul edip siparişi tamamlayın.',
        ],
    ],
    'compare' => [
        'title' => 'Ürün Karşılaştırma',
        'lines' => [
            'Karşılaştırma sayfası, seçtiğiniz ürünleri özellik özellik yan yana gösterir. Seçim ziyaretçiye özeldir.',
            'Ürün ve kategori sayfalarındaki karşılaştırma düğmesiyle ürün ekleyin.',
            'Fiyat, kumaş ve özellik farklarını yan yana inceleyin.',
        ],
    ],
    'favorites' => [
        'title' => 'Favoriler',
        'lines' => [
            'Favoriler sayfası, beğendiğiniz ürünleri sonra dönmek üzere listeler. Liste ziyaretçiye özeldir.',
            'Ürün kartındaki kalp simgesiyle ürünü favorilere ekleyin.',
            'Buradan ürüne dönebilir veya favoriden çıkarabilirsiniz.',
        ],
    ],
    'search' => [
        'title' => 'Arama',
        'lines' => [
            'Arama sayfası, ürünler, kategoriler ve rehber yazıları içinde sözcükle arama yapar; yazdıkça sonuç önerir.',
            'Aradığınız sözcüğü arama kutusuna yazın.',
            'Sonuçlardan ürün, kategori veya yazı sayfasına geçin.',
        ],
    ],
    'order_lookup' => [
        'title' => 'Sipariş Sorgulama',
        'lines' => [
            'Sipariş sorgulama sayfası, verdiğiniz siparişin durumunu üye olmadan öğrenmenizi sağlar. Sipariş bilgisi bu aynada gösterilmez.',
            'Sipariş onayında size bildirilen bilgileri forma girin.',
            'Siparişin durumunu ve ilerlemesini görün.',
        ],
    ],
    'privacy_request' => [
        'title' => 'Kişisel Veri Başvurusu',
        'lines' => [
            'Bu sayfa, kişisel verilerinizle ilgili hakları kullanmak için başvuru formudur: verinize erişme, düzeltme veya silme gibi.',
            'Başvuru türünü seçin ve iletişim bilgilerinizi yazın.',
            'Başvurunuz alınır; kimliğiniz doğrulandıktan sonra yasal süre içinde yanıtlanır.',
        ],
    ],
    'review_access' => [
        'title' => 'Değerlendirme Yap',
        'lines' => [
            'Bu sayfa, satın aldığınız ürünü değerlendirmek için kullanılır.',
            'Siparişinizle ilgili size gönderilen bilgileri girin.',
            'Doğrulandıktan sonra değerlendirme formuna yönlendirilirsiniz.',
        ],
    ],
    'cookie_preferences' => [
        'title' => 'Çerez Tercihleri',
        'lines' => [
            'Bu sayfa, sitenin hangi çerez gruplarını kullanabileceğini seçtiğiniz yerdir. Zorunlu çerezler sitenin çalışması için gereklidir.',
            'Her çerez grubunu ayrı ayrı açıp kapatabilirsiniz.',
            'Tercihinizi istediğiniz zaman bu sayfadan değiştirebilirsiniz.',
        ],
    ],
    'finder' => [
        'title' => 'Hangi Plise Bana Uygun',
        'lines' => [
            'Bu sayfa, birkaç soruyla ihtiyacınıza uygun perde türünü bulmanıza yardım eder.',
            'Odayı, ışık ihtiyacını ve gizlilik beklentinizi seçin.',
            'Size uygun ürünler önerilir; ölçü girerek fiyatı hemen görürsünüz.',
        ],
    ],
    'samples' => [
        'title' => 'Kumaş Numuneleri',
        'lines' => [
            'Bu sayfa, kumaşı satın almadan önce evinizde görmek için numune istemenizi sağlar.',
            'İstediğiniz kumaş ve renkleri seçin.',
            'Teslimat bilgilerinizi yazıp talebi gönderin.',
        ],
    ],
    'version_history' => [
        'title' => 'Sürüm Geçmişi',
        'lines' => [
            'Bu sayfa, sitede yapılan sürüm değişikliklerini listeler.',
        ],
    ],
    'auth_login' => [
        'title' => 'Giriş Yap',
        'lines' => [
            'Giriş sayfası, müşteri hesabınıza e-posta ve şifrenizle girmenizi sağlar. Hesabınızda siparişlerinizi, adreslerinizi, randevularınızı ve faturalarınızı görürsünüz.',
            'E-posta ve şifrenizi yazın.',
            'Şifrenizi unuttuysanız şifre sıfırlama sayfasını kullanın.',
        ],
    ],
    'auth_register' => [
        'title' => 'Üye Ol',
        'lines' => [
            'Üyelik sayfası, müşteri hesabı oluşturur. Üyelik zorunlu değildir; misafir olarak da sipariş verebilirsiniz.',
            'Ad, e-posta ve şifre bilgilerinizi yazın.',
            'Hesabınızla siparişlerinizi ve adreslerinizi tek yerden yönetirsiniz.',
        ],
    ],
    'auth_password_reset_request' => [
        'title' => 'Şifremi Unuttum',
        'lines' => [
            'Bu sayfa, şifrenizi unuttuysanız yenisini belirlemeniz için e-posta ile bağlantı gönderir.',
            'Hesabınızın e-posta adresini yazın.',
            'E-postadaki bağlantıyla yeni şifrenizi belirleyin.',
        ],
    ],
];
