<?php

declare(strict_types=1);

return [
    'title' => 'Sorulan Sorular',
    'model' => 'Sorulan Soru',
    'columns' => [
        'question' => 'Soru',
        'asker' => 'Soran',
        'email' => 'E-posta',
        'locale' => 'Dil',
        'asked_on' => 'Sorulduğu Sayfa',
        'status' => 'Durum',
        'created' => 'Gönderildi',
        'answered_at' => 'Yanıtlandı',
        'answer' => 'Yanıt',
        'listed_on' => 'SSS Listesi',
    ],
    'statuses' => [
        'pending' => 'Yanıt Bekliyor',
        'answered' => 'Yanıtlandı',
        'rejected' => 'Kenara Alındı',
    ],
    'actions' => [
        'answer' => 'Yanıtla',
        'answer_hint' => 'Yanıt, soranın e-posta adresine soru dilinde gönderilir. Yanıtı değiştirmek e-postayı yeniden gönderir.',
        'answered' => 'Yanıt gönderildi.',
        'add' => 'SSS Listesine Ekle',
        'target' => 'Sayfa',
        'target_hint' => 'Soru ve yanıt, seçilen sayfanın bu dildeki SSS listesinin sonuna eklenir; sayfa ve FAQPage verisi aynı listeyi okur.',
        'faq_question' => 'Listede Görünecek Soru',
        'faq_answer' => 'Listede Görünecek Yanıt',
        'added' => 'Soru, sayfanın SSS listesine eklendi.',
        'reject' => 'Kenara Al',
        'rejected' => 'Soru kenara alındı.',
    ],
    'targets' => [
        'home' => 'Ana Sayfa',
        'page' => 'Sayfalar',
        'post' => 'Blog Yazıları',
        'category' => 'Kategoriler',
        'product' => 'Ürünler',
    ],
    'alert' => [
        'title' => 'Yeni soru geldi',
        'action' => 'Soruyu Aç',
    ],
    'errors' => [
        'empty_answer' => 'Yanıt boş olamaz.',
        'length' => 'Soru en çok :question, yanıt en çok :answer karakter olabilir.',
        'full' => 'Bu sayfanın SSS listesi dolu (:count soru).',
        'duplicate' => 'Bu soru sayfanın SSS listesinde zaten var.',
    ],
];
