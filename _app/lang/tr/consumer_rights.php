<?php

declare(strict_types=1);

return [
    'late_delivery' => [
        'title' => 'Geç Teslim Onayı',
        'consent' => 'Tahmini teslim tarihi (:date) :days günlük azami teslim süresini aşıyor. Siparişin bu tarihte teslim edilmesini ayrıca kabul ediyorum.',
        'required' => 'Tahmini teslim tarihi azami teslim süresini aşıyor. Devam etmek için bu tarihi ayrıca onaylayın.',
    ],
    'service_early_start' => [
        'title' => 'Hizmet İçin Erken Başlama Talebi',
        'consent' => 'Ölçü ve montaj hizmetinin cayma süresi dolmadan başlamasını açıkça talep ediyorum. Cayma hakkımı kullanırsam, hizmet başlamış veya tamamlanmışsa ifa edilen kısmın bedelini ödeyeceğimi kabul ediyorum.',
    ],
    'import_charges' => [
        'customer' => 'Yurt dışı teslimatlarda ülkenizde alınabilecek gümrük vergisi, ithalat vergileri ve gümrükleme ücretleri gösterilen toplama dâhil değildir; alınırsa tarafınızca ödenir.',
        'seller' => 'Yurt dışı teslimatlarda ülkenizde alınabilecek gümrük vergisi, ithalat vergileri ve gümrükleme ücretleri satıcıya aittir; sizden ek bir bedel istenmez.',
    ],
    'proof' => [
        'reference' => 'Kargo Firması ve Takip Numarası',
        'hint' => 'Ürünü kargoya verdiyseniz bu bilgiyi iletin; cayma iadesi, ürünün bize ulaşması beklenmeden yapılabilir.',
        'send' => 'Gönderim Kanıtı Bildir',
        'saved' => 'Gönderim bilginiz kaydedildi.',
        'recorded' => 'Bildirdiğiniz gönderim: :reference',
    ],
];
