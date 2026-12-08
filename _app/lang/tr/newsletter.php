<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Bülten kaydınızı onaylayın',
        'heading' => 'E-posta adresinizi onaylayın',
        'body' => 'Bülten kaydı için bir istek aldık. Bu e-posta adresine bülten gönderilmesini istediğinizi doğrulamak için :hours saat içinde aşağıdaki düğmeye tıklayın. Bu isteği siz yapmadıysanız bu iletiyi yok sayabilirsiniz.',
        'button' => 'Kaydımı Onaylıyorum',
        'footer' => ':brand adına gönderilmiştir.',
    ],
    'confirm' => [
        'title' => 'Bülten Onayı',
        'ask' => 'Kampanya ve duyuruları e-posta ile almak istediğinizi onaylıyor musunuz?',
        'button' => 'Evet, Onaylıyorum',
        'done' => 'Teşekkürler, bülten kaydınız onaylandı.',
        'bad' => 'Bu onay bağlantısı geçersiz veya süresi dolmuş. Lütfen bültene yeniden kaydolun.',
    ],
    'form' => [
        'title' => 'Bülten',
        'intro' => 'Yeni ürünler ve kampanyalardan ilk siz haberdar olun.',
        'email' => 'E-Posta Adresiniz',
        'agree' => 'Kampanya ve duyuruları e-posta ile almak istiyorum',
        'agree_required' => 'Devam etmek için e-posta iznini işaretleyin.',
        'notice' => 'Kişisel verilerin işlenmesine ilişkin aydınlatma metni',
        'submit' => 'Kaydol',
        'sent' => 'İsteğiniz alındı. Adresiniz kayıtlı değilse bir onay bağlantısı gönderdik; bağlantıya tıkladığınızda kaydınız tamamlanır.',
        'too_many' => 'Çok fazla deneme yapıldı. Lütfen biraz sonra tekrar deneyin.',
    ],
];
