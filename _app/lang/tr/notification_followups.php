<?php

declare(strict_types=1);

return [
    'settings' => 'Ayarlar',
    'also_sms' => 'Telefonuma SMS de Gönder',
    'variables' => 'Zorunlu Değişkenler',
    'channels' => 'SMS ve WhatsApp',
    'sms_texts' => 'SMS Metinleri (Örnek Verilerle)',
    'broken' => 'Bu metin gönderilemez: :reason',
    'whatsapp_approvals' => 'WhatsApp Şablon Onayları',
    'no_approvals' => 'Meta’dan henüz onay durumu alınmadı.',
    'approval' => ['approved' => 'Onaylı', 'pending' => 'Beklemede', 'rejected' => 'Reddedildi', 'paused' => 'Duraklatıldı', 'disabled' => 'Kapalı'],
    'remind' => 'Hatırlat',
    'reminded' => 'Hatırlatma e-postası gönderildi.',
    'remind_refused' => 'Gönderilmedi: havale artık beklemiyor, adres yok veya bu saat içinde zaten hatırlatıldı.',
    'remaining' => 'Kalan Süre',
    'expired' => 'Süresi Doldu',
    'purchase_suggestion' => 'Satın Alma Önerisi',
    'late' => [
        'action' => 'Geç Gelen Havale',
        'help' => 'Sipariş kapandıktan sonra hesaba geçen parayı kaydeder. Sipariş yeniden açılmaz; tutarın banka üzerinden iade edilmesi gerekir.',
        'recorded' => 'Geç gelen havale kaydedildi; iade için yetkililer uyarıldı.',
        'refused' => 'Kaydedilmedi: siparişin ödemesi hâlâ beklenmekte veya bu havale zaten kayıtlı.',
    ],
    'iys' => [
        'single' => 'İYS Hatası',
        'plural' => 'İYS Hataları',
        'when' => 'Zaman',
        'channels' => ['email' => 'E-Posta', 'sms' => 'SMS', 'phone_call' => 'Arama', 'whatsapp' => 'WhatsApp'],
        'action' => 'İşlem',
        'actions' => ['granted' => 'İzin Bildirimi', 'withdrawn' => 'Ret Bildirimi'],
        'error' => 'Hata Kodu',
        'attempts' => 'Deneme Sayısı',
        'none' => 'Kalıcı İYS hatası yok.',
    ],
];
