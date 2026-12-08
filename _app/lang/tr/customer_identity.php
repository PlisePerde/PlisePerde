<?php

declare(strict_types=1);

return [
    'dealer_prefix_invalid' => 'Ön ek yalnız İngilizce büyük harflerden oluşabilir (A–Z).',
    'sms_code_off' => 'SMS ile kod gönderimi şu anda kapalı. E-posta adresinizi yazın.',
    'sign_in_throttled' => 'Çok fazla deneme yapıldı. :seconds saniye sonra tekrar deneyin.',
    'reset_throttled' => 'Çok fazla istek gönderildi. :seconds saniye sonra tekrar deneyin.',
    'password_confirm_blocked' => 'Çok fazla yanlış deneme yapıldı. Biraz sonra tekrar deneyin.',
    'password_confirm_wrong' => 'Mevcut şifre hatalı.',
    'phone_not_mobile' => 'SMS alabilen bir cep telefonu numarası girin.',
    'profile' => [
        'language' => 'Tercih Edilen Dil',
        'language_help' => 'E-postalar ve belgeler bu dilde gönderilir.',
        'pending_email' => ':email adresine gönderilen kodu girene kadar eski adresiniz geçerlidir.',
        'pending_phone' => ':phone numarasına gönderilen kodu girene kadar eski numaranız geçerlidir.',
        'send_email_code' => 'Yeni E-Postaya Kod Gönder',
        'confirm_email' => 'Yeni E-Postayı Doğrula',
        'cancel_pending' => 'Bekleyen Değişikliği İptal Et',
        'pending_cancelled' => 'Bekleyen değişiklik iptal edildi.',
        'email_code_sent' => 'Doğrulama kodu yeni e-posta adresinize gönderildi.',
        'email_changed' => 'E-posta adresiniz değiştirildi.',
        'phone_waiting' => 'Yeni numara doğrulanana kadar eski numaranız geçerlidir.',
        'consent_whatsapp' => 'Kampanya ve duyuruları WhatsApp ile almak istiyorum',
    ],
    'register' => [
        'privacy_notice' => 'Kişisel verilerinizin nasıl işlendiğini <a href=":url" target="_blank" rel="noopener" class="underline">:name</a> metninde okuyabilirsiniz.',
    ],
    'security' => [
        'other_devices' => 'Diğer Cihazlardan Çıkış Yap',
        'other_devices_help' => 'Bu cihaz dışındaki tüm oturumlar kapanır. Mevcut şifrenizle veya e-postanıza gelen kodla onaylayın.',
        'send_code' => 'E-Postama Kod Gönder',
        'code_sent' => 'Kod e-posta adresinize gönderildi.',
        'code_failed' => 'Kod gönderilemedi. Biraz sonra yeniden deneyin.',
        'code_invalid' => 'Kod hatalı veya süresi dolmuş.',
        'code' => 'E-Posta Kodu',
        'other_devices_done' => 'Diğer cihazlardaki oturumlar kapatıldı.',
    ],
    'reset_link_expired' => 'Şifre sıfırlama bağlantısının süresi dolmuş veya bağlantı geçersiz. Yeni bağlantı isteyin.',
    'notice' => [
        'button' => 'Hesap Güvenliğine Git',
        'password' => [
            'subject' => 'Şifreniz Değiştirildi',
            'body' => 'Hesabınızın şifresi değiştirildi. Bu işlemi siz yapmadıysanız hemen şifrenizi sıfırlayın ve bizimle iletişime geçin.',
        ],
        'email' => [
            'subject' => 'E-Posta Adresiniz Değiştirildi',
            'body' => 'Hesabınızın e-posta adresi değiştirildi. Bu işlemi siz yapmadıysanız hemen bizimle iletişime geçin.',
        ],
        'phone' => [
            'subject' => 'Telefon Numaranız Değiştirildi',
            'body' => 'Hesabınızın telefon numarası değiştirildi. Bu işlemi siz yapmadıysanız hemen şifrenizi değiştirin ve bizimle iletişime geçin.',
        ],
    ],
    'erased' => [
        'subject' => 'Hesabınız Silindi',
        'body' => 'Talebiniz üzerine hesabınız silindi ve kişisel bilgileriniz anonimleştirildi. Yasa gereği saklanması gereken sipariş ve fatura kayıtları yasal süre sonuna kadar tutulur.',
    ],
    'address' => [
        'country' => 'Ülke',
        'region' => 'Eyalet / Bölge',
        'city' => 'Şehir',
        'postal_invalid' => 'Posta kodu seçilen ülkenin biçimine uymuyor.',
        'service_area' => 'Montaj ve ölçüm hizmeti verilir',
    ],
    'orders' => [
        'status_filter' => 'Durum',
    ],
    'returns' => [
        'refund_done' => ':amount (yapıldı)',
        'refund_pending' => ':amount (işleniyor)',
        'refund' => 'Para İadesi',
    ],
    'guest_checkout_disabled' => 'Sipariş vermek için giriş yapın veya üye olun.',
    'group_changed' => 'Müşteri grubunuz değişti; sepetinizdeki fiyatlar güncellendi. Lütfen yeni toplamı kontrol edin.',
];
