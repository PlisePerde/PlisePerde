<?php

declare(strict_types=1);

return [
    'intro' => 'Sitedeki bütün soru ve yanıtlar tek kutuda aranır: sayfalar, rehberler, kategoriler ve ürünler.',
    'count' => '{1} :count Soru|[2,*] :count Soru',
    'search' => [
        'label' => 'Sorularda Ara',
        'placeholder' => 'Örneğin: montaj, ölçü, kargo süresi',
        'found' => '{0} Eşleşen yanıt yok.|{1} :count yanıt bulundu.|[2,*] :count yanıt bulundu.',
        'source' => 'Yanıtın yer aldığı sayfa:',
    ],
    'ask' => [
        'title' => 'Yanıt Bulunamadı mı?',
        'text' => 'Soru ekibe iletilir; yanıt, yazılan e-posta adresine gelir.',
        'button' => 'Soru Sor',
    ],
    'empty' => [
        'title' => 'Bu Aramaya Uyan Yanıt Yok',
        'text' => 'Soruyu ekibe iletmek bir dakika sürer. Yanıt, yazılan e-posta adresine gönderilir.',
    ],
    'form' => [
        'title' => 'Soru Gönder',
        'text' => 'Yanıt e-postayla gelir. Ad ve adres sitede görünmez.',
        'question' => 'Soru',
        'name' => 'Ad Soyad',
        'email' => 'E-posta',
        'email_hint' => 'Yalnız yanıtı göndermek için kullanılır.',
        'submit' => 'Soruyu Gönder',
        'cancel' => 'Vazgeç',
        'sent' => 'Soru ekibe ulaştı. Yanıt, yazılan e-posta adresine gönderilecek.',
        'too_many' => 'Kısa sürede çok soru gönderildi. Biraz sonra yeniden deneyin.',
    ],
];
