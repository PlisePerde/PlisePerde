<?php

declare(strict_types=1);

return [
    'store' => [
        'title' => 'Ödemenizi Bildirin',
        'file' => 'Dekont',
        'hint' => 'PDF, JPG, PNG veya WebP. Ödemeyi yaptıysanız dekontu yükleyin ya da yalnız "Ödememi Yaptım" deyin.',
        'upload' => 'Dekontu Yükle',
        'paid' => 'Ödememi Yaptım',
        'under_review' => 'Ödemeniz bildirildi. Havale hesabımıza ulaştığında siparişinizi onaylayacağız.',
        'rejected' => 'Havale onaylanamadı. Lütfen yeni bir dekont yükleyin.',
        'too_many' => 'Çok fazla deneme yapıldı. Lütfen biraz sonra tekrar deneyin.',
        'refused' => 'Bu işlem şu anda yapılamıyor. Dekont dosyası okunamadı, çok büyük ya da izin verilen dekont sayısı doldu.',
    ],
    'admin' => [
        'receipts_count' => 'Dekont Sayısı',
        'review_overdue' => 'İnceleme Süresi Aşıldı',
        'download' => 'Dekontu İndir',
        'choose' => 'Dekont',
        'reused_short' => 'Aynı dosya başka siparişte de var',
        'reused_heading' => 'Bu dekont başka siparişte de kullanılmış',
        'reused' => 'Aynı dosya şu siparişlerde de yüklü: :orders. Onaylamadan önce banka hareketini kontrol edin; tek havale iki siparişi ödemiş olabilir.',
    ],
];
