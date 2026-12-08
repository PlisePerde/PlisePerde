<?php

declare(strict_types=1);

// Optional customer mails: installation completed (CK-028), packed, partial shipment, newsletter welcome.
return [
    'installation' => [
        'subject' => 'Montajınız tamamlandı',
        'heading' => 'Montajınız tamamlandı',
        'body' => 'Montaj ekibimiz işi tamamladı. Teslim tutanağınız ayrıca e-postayla size ulaşır; sorunuz olursa bu e-postayı yanıtlayabilirsiniz.',
        'satisfaction' => 'Deneyiminizi bizimle paylaşırsanız hizmetimizi geliştirmemize yardımcı olursunuz.',
        'action' => 'Memnuniyetinizi Paylaşın',
        'footer' => ':brand · Bu ileti, montaj ziyaretiniz tamamlandığı için gönderilen bilgilendirmedir.',
    ],
    'packed' => [
        'subject' => 'Siparişiniz hazırlandı: :number',
        'heading' => 'Siparişiniz paketlendi',
        'body' => 'Siparişiniz (:number) paketlendi ve gönderime hazır. Kargoya verildiğinde takip bilgisiyle birlikte yeniden haber vereceğiz.',
    ],
    'partial' => [
        'subject' => 'Siparişinizin bir bölümü yola çıktı: :number',
        'heading' => 'Siparişinizin bir bölümü kargoda',
        'body' => 'Siparişinizin (:number) bir bölümü :tracking takip numarasıyla kargoya verildi. Kalan ürünler ayrı gönderilir; her gönderim için ayrıca haber vereceğiz.',
    ],
    'newsletter_welcome' => [
        'subject' => 'Bültenimize hoş geldiniz',
        'heading' => 'Bültenimize hoş geldiniz',
        'body' => 'Bültene kaydolduğunuz için teşekkür ederiz. Yeni ürünlerden ve kampanyalardan haberdar olacaksınız. Dilediğiniz zaman abonelikten çıkabilirsiniz.',
        'unsubscribe' => 'Abonelikten Çık',
        'footer' => ':brand · Bu ticari iletiyi onayınız doğrultusunda aldınız.',
    ],
];
