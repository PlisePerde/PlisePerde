<?php

declare(strict_types=1);

return [
    'title' => 'Ayar Aktarımı',
    'help_title' => 'Ayarları Başka Kuruluma Taşıma',
    'help' => 'Ayarlar JSON dosyası olarak dışa aktarılır ve başka bir kurulumda içe aktarılır. Şifreli değerler (anahtarlar, şifreler) dosyaya yazılmaz; yeni kurulumda elle girilir. İçe aktarmadan önce dosya denetlenir; geçersiz bir değer varsa hiçbir ayar değişmez.',
    'import' => 'İçe Aktar',
    'file' => 'Ayar Dosyasının İçeriği',
    'file_hint' => 'İndirdiğiniz JSON dosyasını bir metin düzenleyicide açıp içeriğini buraya yapıştırın.',
    'export' => 'Dışa Aktar',
    'export_help' => 'Dosyaya şifreli değerler yazılmaz.',
    'groups' => 'Ayar Grupları',
    'groups_hint' => 'Hiçbiri seçilmezse tüm gruplar aktarılır.',
    'include_critical' => 'Kritik Ayarları da Ekle',
    'include_critical_hint' => 'Site adresi ve yönetim yolu dosyaya yazılır. Başka bir sitenin adresini bu kuruluma getirmemek için varsayılan olarak kapalıdır.',
    'check' => 'Dosyayı Denetle',
    'apply' => 'Değişiklikleri Uygula',
    'apply_confirm' => 'Denetlenen dosyadaki değişiklikler hepsi birden uygulanır. Devam edilsin mi?',
    'confirm_critical' => 'Site adresini veya yönetim yolunu değiştiren anahtarlar da uygulansın: :keys',
    'critical_unconfirmed' => 'Kritik anahtarlar için ayrı onay gerekir.',
    'no_file' => 'Önce bir ayar dosyası seçin.',
    'unreadable' => 'Dosya okunamadı veya bu sürümün ayar biçimine uymuyor.',
    'report' => '{0} Dosyada değişen ayar yok (:ignored atlandı, :invalid geçersiz).|{1} 1 ayar değişecek (:ignored atlandı, :invalid geçersiz).|[2,*] :count ayar değişecek (:ignored atlandı, :invalid geçersiz).',
    'applied' => '{1} 1 ayar içe aktarıldı.|[2,*] :count ayar içe aktarıldı.',
    'lists' => [
        'changes' => 'Değişecek Ayarlar',
        'invalid' => 'Geçersiz Değerler (hiçbiri uygulanmaz)',
        'ignored' => 'Atlanan Ayarlar',
        'secrets' => 'Elle Girilecek Şifreli Değerler',
        'missing_files' => 'Bu kurulumda bulunmayan dosyalar',
    ],
];
