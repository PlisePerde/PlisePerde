<?php

declare(strict_types=1);

return [
    'finalised_note' => 'Ödeme sonraki bir günde onaylandığı için teslim tarihi yeniden hesaplandı.',
    'finalised_title' => 'Sipariş :number için kesin teslim tarihi :date oldu',
    'finalised_beyond_title' => 'Sipariş :number: teslim tarihi (:date) azami süreyi aşıyor',
    'finalised_body' => 'Ödeme sonraki bir günde onaylandığı için tarih ileri alındı. Müşteriyi bilgilendirin.',
    'finalised_beyond_body' => 'Yeni tarih :days günlük azami teslim süresini aşıyor ve müşterinin ayrı onayı yok. Müşteriyi hemen bilgilendirip onayını alın.',
    'open_orders' => 'Siparişleri Aç',
    'performance_deadline' => [
        'due_soon' => 'İfa edilemeyeceği bildirilen siparişin (:reference) yasal para iadesi süresi :date tarihinde doluyor.',
        'overdue' => 'İfa edilemeyeceği bildirilen siparişin (:reference) yasal para iadesi süresi :date tarihinde doldu; iadeyi hemen yapın.',
    ],
    'performance_refund_due' => 'İfa İmkânsızlığı: Son İade Günü',
    'late_accepted_at' => 'Geç Teslim Onayı',
    'early_start_accepted_at' => 'Hizmet Erken Başlama Talebi',
    'import_charges' => 'Gümrük ve İthalat Vergisini Ödeyen',
    'payee_override_reason' => 'Farklı Ada Ödeme Gerekçesi',
    'payee_override_help' => 'Hesap sahibi siparişin müşterisi değil. Gerekçe iade kaydında saklanır ve denetim günlüğüne yazılır.',
    'record_proof' => 'Gönderim Kanıtını Kaydet',
    'proof_reference' => 'Kargo Firması ve Takip Numarası',
    'proof_help' => 'Kanıt kaydedilince cayma iadesi, ürünün ulaşması beklenmeden yapılabilir. Ürün geldiğinde yine teslim alınıp muayene edilir.',
    'proof_recorded' => 'Gönderim kanıtı kaydedildi.',
    'proof_at' => 'Gönderim Kanıtı Zamanı',
    'proof_title' => 'Cayma talebi için gönderim kanıtı geldi',
    'proof_body' => 'Gönderi: :reference. Kanıtı kontrol edin; iade artık bekletilemez.',
    'full_withdrawal_default' => 'Evet (Tam Cayma, Varsayılan)',
    'full_withdrawal_note' => 'Siparişteki tüm ürünler cayma ile iade edildiği için gidiş kargo bedeli iadeye eklendi.',
    'address' => [
        'action' => 'Teslimat Adresini Düzelt',
        'help' => 'Satış anındaki sipariş adresi değişmez; düzeltme ayrı bir sevkiyat kaydı olarak saklanır. Ülke değiştirilemez; hizmet satırı olan siparişte il ve ilçe de değişmez.',
        'saved' => 'Teslimat adresi düzeltildi.',
        'corrected' => 'düzeltildi',
        'reason' => 'Düzeltme Gerekçesi',
        'fields' => [
            'first_name' => 'Ad', 'last_name' => 'Soyad', 'company_name' => 'Firma', 'address_line1' => 'Adres', 'address_line2' => 'Adres (Devam)',
            'neighbourhood_name' => 'Mahalle', 'district_name' => 'İlçe', 'province_name' => 'İl', 'postal_code' => 'Posta Kodu', 'phone' => 'Telefon', 'directions' => 'Adres Tarifi',
        ],
    ],
];
