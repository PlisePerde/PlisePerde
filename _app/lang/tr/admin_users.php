<?php

declare(strict_types=1);

return [
    'status' => 'Durum',
    'statuses' => [
        'active' => 'Etkin',
        'suspended' => 'Devre Dışı',
        'anonymized' => 'Anonimleştirildi',
    ],
    'suspend' => 'Devre Dışı Bırak',
    'suspend_confirm' => 'Hesap silinmez; kişi giriş yapamaz ve açık oturumları hemen kapanır.',
    'suspended' => 'Hesap devre dışı bırakıldı',
    'reactivate' => 'Yeniden Etkinleştir',
    'reactivated' => 'Hesap yeniden etkinleştirildi',
    'reset_mfa' => 'İki Aşamalı Doğrulamayı Sıfırla',
    'reset_mfa_confirm' => 'Kişinin doğrulama uygulaması ve kurtarma kodları silinir, açık oturumları kapanır. Sonraki girişte yeni bir cihaz tanımlar.',
    'mfa_reset' => 'İki aşamalı doğrulama sıfırlandı',
];
