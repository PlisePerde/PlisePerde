<?php

declare(strict_types=1);

return [
    'source' => [
        'library' => 'Medya Kütüphanesi',
        'youtube' => 'YouTube',
        'vimeo' => 'Vimeo',
        'dailymotion' => 'Dailymotion',
        'link' => 'Doğrudan Adres',
    ],
    'title' => 'Videolar',
    'model' => 'Video',
    'fields' => [
        'source_kind' => 'Kaynak',
        'source_library' => 'Medya Kütüphanesi',
        'source_link' => 'Adres',
        'media' => 'Kütüphane Videosu',
        'media_hint' => 'Yalnız MP4 ve WebM dosyaları listelenir. Dosyayı Medya Kütüphanesi › Video Yükle ile ekleyin.',
        'url' => 'Video Adresi',
        'url_hint' => 'YouTube, Vimeo, Dailymotion adresi ya da .mp4 / .webm dosyasının tam adresi. Başlık, süre ve kapak, alan boşsa sağlayıcıdan alınır.',
        'poster' => 'Kapak Görseli',
        'poster_hint' => 'Boş bırakılırsa kütüphane videosunda dosyadan, sağlayıcı videosunda sağlayıcıdan alınan kare kullanılır.',
        'duration' => 'Süre (saniye)',
        'title_field' => 'Başlık',
        'description' => 'Açıklama',
        'transcript' => 'Döküm',
        'transcript_hint' => 'Videonun yazıya dökülmüş hâli; sayfada açılır bölümde görünür.',
        'status' => 'Durum',
        'published_at' => 'Yayın Tarihi',
        'featured' => 'Öne Çıkan Video',
        'featured_hint' => 'Sayfa açılışında oynatıcıda görünen video. Yalnız bir video öne çıkarılabilir.',
        'sort_order' => 'Sıra',
        'detected' => 'Algılanan Kaynak',
    ],
    'table' => [
        'cover' => 'Kapak',
        'title' => 'Başlık',
        'source' => 'Kaynak',
        'duration' => 'Süre',
        'languages' => 'Diller',
        'publish' => 'Yayına Al',
        'archive' => 'Arşivle',
        'open' => 'Aç',
        'edit_page' => 'Sayfayı Düzenle',
    ],
    'errors' => [
        'bad_link' => 'Bu adres tanınan bir video adresi değil. YouTube, Vimeo, Dailymotion ya da https ile başlayan .mp4 / .webm adresi girin.',
        'file_required' => 'Kütüphaneden bir video seçin.',
        'not_a_video' => 'Seçilen dosya bir video değil ya da silinmiş.',
        'title_required' => 'Yayına almak için en az bir dilde başlık yazın.',
        'duplicate' => 'Bu video zaten eklenmiş.',
    ],
    'callout' => [
        'empty_title' => 'Henüz yayında video yok',
        'empty' => 'Sayfa videosuz da yayındadır; ilk video yayına alınınca oynatıcı ve kapak ızgarası görünür.',
    ],
];
