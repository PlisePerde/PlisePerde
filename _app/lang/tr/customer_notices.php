<?php

declare(strict_types=1);

return [
    'open' => 'Ayrıntıları Görüntüle',
    'sample_reason' => 'Kumaş tedariki gecikti.',
    'footer' => ':brand · Bu ileti talebiniz veya siparişinizle ilgili bilgilendirmedir.',
    'cannot_fulfil' => [
        'subject' => 'Siparişiniz yerine getirilemiyor, :number',
        'heading' => 'Siparişiniz yerine getirilemiyor',
        'body' => 'Sipariş :number ile ilgili edimimizi yerine getiremiyoruz. Neden: :reason Ödemeleriniz, bildirimden itibaren :days gün içinde iade edilir.',
    ],
    'privacy_request_rejected' => [
        'subject' => 'Kişisel veri başvurunuz hakkında',
        'heading' => 'Başvurunuz sonuçlandırılamadı',
        'body' => 'Başvurunun size ait olduğunu doğrulayamadığımız için hiçbir veri paylaşılmadı ve işlem yapılmadı. Gerekçe: :reason Kimliğinizi doğrulayarak yeniden başvurabilirsiniz.',
    ],
    'privacy_request_answered' => [
        'subject' => 'Kişisel veri başvurunuz yanıtlandı',
        'heading' => 'Başvurunuz sonuçlandı',
        'body' => 'Başvuru numarası: :number. Yanıtımız: :answer',
    ],
    'privacy_request_refused' => [
        'subject' => 'Kişisel veri başvurunuz hakkında',
        'heading' => 'Başvurunuz reddedildi',
        'body' => 'Başvuru numarası: :number. Gerekçeli yanıtımız: :answer',
    ],
    'erasure_waiting' => [
        'subject' => 'Hesap silme talebiniz alındı',
        'heading' => 'Hesap silme talebiniz bekliyor',
        'body' => 'Açık bir siparişiniz, iade veya servis talebiniz ya da sonuçlanmamış bir para iadeniz olduğu için hesabınız henüz silinemedi. Talebiniz kaydedildi; bu işlemler tamamlanınca hesabınız silinecek ve size bilgi vereceğiz.',
    ],
];
