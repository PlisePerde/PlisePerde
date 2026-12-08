<?php

declare(strict_types=1);

return [
    'api' => [
        'title' => 'Merchant API',
        'summary' => 'Son gönderim :time, :sent gönderildi, :removed kaldırıldı, :failed reddedildi (sırada bekliyor)',
        'errors' => 'Hatalı Ürünler',
    ],
    'og_media' => 'Paylaşım Görseli (Open Graph)',
    'og_media_hint' => 'Medya kütüphanesinden bir görsel seçin; boşsa genel varsayılan görsel kullanılır.',
    'schema_override' => 'JSON-LD Parçası (İleri Düzey)',
    'schema_override_hint' => 'Sayfanın yapılandırılmış veri grafiğine eklenecek tek bir schema.org nesnesi. "@type" zorunludur, "@context" yazmayın.',
    'canonical_invalid' => 'Asıl adres bu sitenin aynı dildeki, yayında ve dizine açık bir sayfasının tam adresi olmalıdır (sonu / ile biter).',
    'schema_errors' => [
        'too_long' => 'JSON-LD parçası çok uzun.',
        'invalid_json' => 'Geçerli bir JSON değil.',
        'not_an_object' => 'Parça tek bir JSON nesnesi olmalıdır.',
        'type_not_allowed' => 'Bu "@type" türüne izin verilmiyor (izinli: Product, CollectionPage, BlogPosting, WebPage, FAQPage, ContactPage).',
        'missing_type' => '"@type" alanı zorunludur.',
        'context_not_allowed' => '"@context" yazmayın; sayfa kendi bağlamını ekler.',
    ],
    'signal_conflict' => 'Dikkat: bu sinyaller açık ama ilgili botların tamamı kapalı: :signals',
    'google_category' => 'Google Ürün Kategorisi',
    'google_category_hint' => 'Merchant Center için Google ürün taksonomisi karşılığı; boşsa üst kategoriden alınır.',
    'states' => [
        'ready' => 'Hazır',
        'not_generated' => 'Henüz üretilmedi',
        'zone_inactive' => 'Bölge Kapalı',
        'currency_mismatch' => 'Bölgenin para birimi besleme ile uyuşmuyor',
    ],
];
