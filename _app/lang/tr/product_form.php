<?php

declare(strict_types=1);

return [
    'variant_signature_taken' => 'Bu üründe aynı kumaş (ya da standart üründe varsayılan) varyant zaten var.',
    'matrix_required' => 'Matris fiyatlı ürün, etkin bir fiyat tablosu atanmadan taslaktan çıkamaz.',
    'rate_too_high' => 'Vergi oranı yüzde 100\'ü geçemez.',
    'recipe_required' => 'Stok takipli ölçüye özel ürün, etkin bir reçetesi olmadan yayımlanamaz. Önce ürünü taslak olarak kaydedip reçetesini etkinleştirin.',
    'mapping_required' => 'Reçetenin seçimden malzeme aldığı bazı seçeneklerin malzeme eşlemesi eksik. Seçenek gruplarında “Malzeme Eşlemesi”ni tamamlayın.',
    'variant_material_required' => 'Stok takipli ürün, her etkin varyantı bir stok malzemesine bağlı olmadan yayımlanamaz.',
    'variant_package' => [
        'package_length_mm' => 'Paket Uzunluğu (mm)',
        'package_width_mm' => 'Paket Genişliği (mm)',
        'package_height_mm' => 'Paket Yüksekliği (mm)',
        'weight_g' => 'Paket Ağırlığı (g)',
        'hint' => 'Hazır ürünün paketi sabittir; kargo bu değerlerden hesaplanır. Dördü de dolu olmalıdır.',
    ],
];
