<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Kişisel veri başvurunuzu onaylayın',
        'heading' => 'Başvurunuzu onaylayın',
        'body' => 'Kişisel verilerinizle ilgili bir başvuru aldık. Başvurunun size ait olduğunu doğrulamak için :hours saat içinde aşağıdaki düğmeye tıklayın. Bu başvuruyu siz yapmadıysanız bu iletiyi yok sayabilirsiniz.',
        'button' => 'Başvurumu Onaylıyorum',
        'footer' => ':brand adına gönderilmiştir.',
    ],
    'form' => [
        'title' => 'Kişisel Veri Başvurusu',
        'intro' => 'KVKK kapsamındaki haklarınızı kullanmak için bu formu doldurun. Kimliğinizi doğrulamak için e-posta adresinize bir onay bağlantısı göndereceğiz.',
        'email' => 'E-Posta Adresi',
        'kind' => 'Başvuru Türü',
        'kinds' => [
            'portability' => 'Verilerimin taşınabilir biçimde aktarılmasını istiyorum',
            'recipients' => 'Verilerimin kimlere aktarıldığını öğrenmek istiyorum',
            'notify_recipients' => 'Düzeltme veya silmenin, verilerimin aktarıldığı kişilere bildirilmesini istiyorum',
            'restriction' => 'Verilerimin işlenmesinin kısıtlanmasını istiyorum',
            'export' => 'Verilerimin bir kopyasını istiyorum',
            'erasure' => 'Verilerimin silinmesini istiyorum',
            'rectification' => 'Verilerimin düzeltilmesini istiyorum',
            'objection' => 'Veri işlemeye itiraz ediyorum',
        ],
        'description' => 'Açıklama (isteğe bağlı)',
        'submit' => 'Başvuruyu Gönder',
        'sent' => 'Başvurunuz alındı. E-posta adresinize bir onay bağlantısı gönderdik; bağlantıya tıkladığınızda başvurunuz işleme alınır.',
        'too_many' => 'Çok fazla deneme yapıldı. Lütfen biraz sonra tekrar deneyin.',
    ],
    'verified' => [
        'title' => 'Başvuru Onayı',
        'ask' => 'Bu e-posta adresinin size ait olduğunu ve başvuruyu sizin yaptığınızı onaylıyor musunuz?',
        'button' => 'Evet, Onaylıyorum',
        'ok' => 'Başvurunuzu onayladınız. Yasal süre içinde size dönüş yapacağız.',
        'bad' => 'Bu onay bağlantısı geçersiz veya süresi dolmuş. Lütfen başvurunuzu yeniden yapın.',
    ],
    'staff' => [
        'review_free_text' => '{1} Silinen hesabın (:reference) yayımlanan :count yorum veya sorusu var; metinde kişisel bilgi olup olmadığını inceleyin.|[2,*] Silinen hesabın (:reference) yayımlanan :count yorum veya sorusu var; metinlerde kişisel bilgi olup olmadığını inceleyin.',
        'due_soon' => 'Kişisel veri başvurusunun süresi :days gün içinde doluyor (son tarih :date).',
        'overdue' => 'Kişisel veri başvurusunun yasal yanıt süresi geçti (son tarih :date).',
    ],
];
