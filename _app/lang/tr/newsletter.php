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
        'title' => 'E-Bülten',
        'intro' => 'Yeni ürünler, bayi programı ve sektör gelişmelerinden haberdar olun.',
        'email' => 'E-posta adresiniz',
        'notice' => 'KVKK Aydınlatma Metni',
        'placeholder' => 'ornek@firma.com',
        'consent_note' => 'Abone olarak :notice’ni kabul etmiş olursunuz.',
        'submit' => 'Abone Ol',
        'sent' => 'İsteğiniz alındı. Adresiniz kayıtlı değilse bir onay bağlantısı gönderdik; bağlantıya tıkladığınızda kaydınız tamamlanır.',
        'too_many' => 'Çok fazla deneme yapıldı. Lütfen biraz sonra tekrar deneyin.',
    ],
];
