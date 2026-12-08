<?php

declare(strict_types=1);

// The contact page form.
return [
    'title' => 'Bize Yazın',
    'kinds' => ['message' => 'Mesaj Gönder', 'callback' => 'Beni Arayın'],
    'fields' => [
        'topic' => 'Konu',
        'name' => 'Adınız Soyadınız',
        'email' => 'E-Posta',
        'phone' => 'Telefon',
        'preferred_time' => 'Uygun Zaman',
        'message' => 'Mesajınız',
    ],
    'attributes' => [
        'topic' => 'Konu',
        'name' => 'Ad soyad',
        'email' => 'E-posta',
        'phone' => 'Telefon',
        'preferred_time' => 'Uygun zaman',
        'message' => 'Mesaj',
    ],
    'send' => 'Gönder',
    'sent' => 'Talebiniz alındı. En kısa sürede dönüş yapacağız.',
    'too_many' => 'Çok sık gönderim yapıldı.',
    'privacy' => 'Bilgileriniz yalnız talebinizi yanıtlamak için kullanılır.',
];
