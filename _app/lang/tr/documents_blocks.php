<?php

declare(strict_types=1);

return [
    'page' => 'Sayfa :page / :pages',
    'commercial' => [
        'title' => ':value',
        'tax_office' => 'Vergi Dairesi: :value',
        'tax_number' => 'Vergi No: :value',
        'mersis' => 'MERSİS: :value',
        'trade_registry' => 'Ticaret Sicil No: :value',
        'chamber' => 'Meslek Odası: :value',
        'kep' => 'KEP: :value',
    ],
    'order' => [
        'date' => 'Sipariş Tarihi',
        'status' => 'Sipariş Durumu',
        'payment' => 'Ödeme Yöntemi',
        'installments' => 'Taksit',
        'installment_count' => ':count Taksit',
        'single_payment' => 'Tek Çekim',
        'note' => 'Sipariş Notu',
    ],
    'customer' => [
        'title' => 'Müşteri',
        'phone' => 'Telefon',
        'email' => 'E-posta',
        'address' => 'Teslimat Adresi',
        'province' => 'Teslim İli',
    ],
    'line' => [
        'no' => 'Satır',
        'unit_price_net' => 'Birim Fiyat (KDV Hariç)',
        'unit_price_gross' => 'Birim Fiyat (KDV Dâhil)',
        'discount' => 'İndirim',
        'total_net' => 'Satır Toplamı (KDV Hariç)',
        'total_gross' => 'Satır Toplamı (KDV Dâhil)',
    ],
    'totals' => [
        'subtotal' => 'Ara Toplam (KDV Hariç)',
        'discount' => 'İndirim',
        'shipping' => 'Kargo',
        'tax_base' => 'KDV Matrahı',
        'vat' => 'KDV (:rate)',
        'total' => 'Genel Toplam',
    ],
    'shipping' => [
        'title' => 'Kargo',
        'parcels' => 'Paket Sayısı',
        'weight' => 'Ağırlık',
        'shipment' => 'Gönderi No',
    ],
    'production' => [
        'no_jobs' => 'Bu siparişte henüz üretim işi yok; iş açıldığında imalat kâğıdı dolacaktır.',
        'nothing_to_pick' => 'Seçili siparişlerde rezerve edilmiş malzeme yok; toplanacak bir şey bulunmuyor.',
        'reprint' => 'YENİDEN BASIM',
        'job' => 'Üretim İşi',
        'lot' => 'Parti No',
        'note' => 'Not',
        'open_job' => 'İşi Açmak İçin Okutun',
        'barcode' => 'Satır Barkodu',
    ],
    'delivery_receipt' => [
        'date' => 'Tarih',
    ],
    'warranty' => [
        'excluded_title' => 'Garanti Kapsamı Dışındaki Durumlar',
        'excluded' => 'Garanti kapsamı dışındaki durumlar için satış sözleşmesindeki ve garanti koşullarındaki hükümler geçerlidir.',
        'service' => 'Servis talebi açmak için QR kodu okutun.',
    ],
    'blocked_missing_locale' => 'Belge dilinde bir metin eksik olduğu için belge üretilemedi.',
    'installation' => [
        'title' => 'Montaj Föyü',
        'kind' => 'İş Türü',
        'scheduled' => 'Randevu Zamanı',
        'address' => 'Adres',
        'directions' => 'Adres Tarifi',
        'signature' => 'Ekip İmzası',
    ],
];
