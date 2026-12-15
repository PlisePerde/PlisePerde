<?php

declare(strict_types=1);

// The order page in every state and the checkout note for a cart that changed.
return [
    'derived' => [
        'partially_shipped' => 'Kısmen Kargoda',
        'refunded' => 'İade Edildi',
        'partially_refunded' => 'Kısmen İade Edildi',
        'refund_pending' => 'İade Bekleniyor',
        'deposit_received' => 'Kapora Alındı',
        'payment_expired' => 'Süresi Doldu',
    ],
    'payment_state' => [
        'awaiting' => 'Ödeme Bekleniyor',
        'on_delivery' => 'Kapıda Ödenecek',
        'received' => 'Ödeme Alındı',
        'failed' => 'Ödeme Başarısız',
        'checking' => 'Ödeme Kontrol Ediliyor',
        'refunded' => 'İade Edildi',
        'partially_refunded' => 'Kısmen İade Edildi',
    ],
    'failures' => [
        'declined' => 'Ödemeniz onaylanmadı. Kart bilgilerinizi kontrol edip yeniden deneyin, başka bir kart kullanın veya havale ile ödeyin.',
        'session_lost' => 'Ödeme formu tamamlanmadan kapandı. Ödemeyi yeniden başlatabilirsiniz.',
        'not_found_at_provider' => 'Ödeme sağlayıcısında bir tahsilat bulunamadı. Ödemeyi yeniden başlatabilirsiniz.',
        'amount_mismatch' => 'Tahsil edilen tutar sipariş tutarıyla eşleşmedi; tutar iade edilir.',
    ],
    'checking' => 'Ödemeniz kontrol ediliyor. Sonuç netleşene kadar yeniden ödeme yapmayın; sonucu bu sayfada ve e-postayla göreceksiniz.',
    'cancel_reason_label' => 'İptal Nedeni',
    'cancel_reasons' => [
        'payment_expired' => 'Ödeme Süresi Doldu',
        'customer_cancelled' => 'Siparişi siz iptal ettiniz',
        'customer_edit' => 'Siparişi değiştirmek için iptal ettiniz',
        'customer_request_approved' => 'İptal Talebiniz Onaylandı',
        'cod_refused' => 'Teslimat Kabul Edilmedi',
        'consent_withdrawn' => 'Onay Geri Çekildi',
        'shop' => 'Mağaza Tarafından İptal Edildi',
    ],
    'refund' => ':amount iade edildi (:date)',
    'production' => 'Hazırlık Adımları',
    'card' => [
        'pending' => 'Ödeme tamamlanmadı.',
    ],
    'countdown' => [
        'label' => 'Kalan Süre',
        'expired' => 'Süre Doldu',
    ],
    'transfer' => [
        'amount' => 'Tutar',
        'reference' => 'Açıklamaya Yazılacak Kod',
        'copy' => 'Kopyala',
        'copied' => 'Kopyalandı',
        'whatsapp' => 'Dekontu WhatsApp ile Gönderin',
        'title' => 'Havale Bilgileri',
        'amount_due' => 'Ödenecek Tutar',
        'whatsapp_message' => ':number numaralı siparişimin dekontunu gönderiyorum.',
    ],
    'last_movement' => 'Son Hareket: :date',
    'after_sales' => 'İade veya servis talebi için aşağıdaki iletişim kanallarını kullanabilir ya da üye hesabınızdan talep açabilirsiniz.',
    'reorder_title' => 'Tekrar Sipariş',
    'reorder_unavailable' => ':name artık satışta değil.',
    'summary' => [
        'title' => 'Sipariş Özeti',
        'date' => 'Sipariş Tarihi',
        'quantity' => ':count adet',
        'contact' => 'Bize Ulaşın',
        'payment_methods' => [
            'card' => 'Banka veya Kredi Kartı',
            'bank_transfer' => 'Havale/EFT',
            'cash_on_delivery' => 'Kapıda Ödeme',
        ],
        'totals' => [
            'subtotal' => 'Ara Toplam',
            'discount' => 'İndirim',
            'shipping' => 'Kargo',
            'cash_on_delivery_fee' => 'Kapıda Ödeme Ücreti',
            'tax' => 'İçindeki KDV',
            'total' => 'Toplam',
        ],
        'addresses' => [
            'shipping' => 'Teslimat Adresi',
            'billing' => 'Fatura Adresi',
            'shipping_billing' => 'Teslimat ve Fatura Adresi',
        ],
    ],
    'delivered_on' => 'Teslim Tarihi: :date',
    'checkout' => [
        'cod_products' => 'Sepetinizdeki bazı ürünler için kapıda ödeme sunulmuyor.',
        'payment_region' => 'Seçtiğiniz ödeme yöntemi bu bölgede sunulmuyor. Lütfen başka bir yöntem seçin.',
    ],
];
