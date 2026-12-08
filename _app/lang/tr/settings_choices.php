<?php

declare(strict_types=1);

return [
    'messaging_sms_provider' => ['netgsm' => 'Netgsm', 'fake' => 'Deneme sürücüsü (gerçek SMS göndermez)'],
    'messaging_iys_provider' => ['iys' => 'İYS (REST)', 'fake' => 'Deneme Sürücüsü'],
    'regions_fx_provider' => ['tcmb_evds' => 'TCMB EVDS', 'fake' => 'Deneme Sürücüsü'],
    'regions_fx_rate_type' => ['forex_buying' => 'Döviz Alış', 'forex_selling' => 'Döviz Satış', 'banknote_buying' => 'Efektif Alış', 'banknote_selling' => 'Efektif Satış'],
    'integrations_ai_provider' => ['fake' => 'Deneme Sürücüsü', 'anthropic' => 'Claude (Anthropic)'],
    'messaging_mail_domain_state' => ['ok' => 'Doğrulandı', 'pending' => 'Bekliyor', 'missing' => 'Kurulmadı'],
    'messaging_channel_fallback' => ['next_channel' => 'Sıradaki Kanalı Dene', 'skip' => 'Gönderimi Atla'],
    'modes' => ['live' => 'Canlı', 'sandbox' => 'Deneme (sandbox)'],
    'backup_daily_type' => ['db' => 'Yalnız Veritabanı', 'files' => 'Yalnız Dosyalar', 'full' => 'Tam Yedek'],
    'automations_abandoned_cart_code_type' => ['percent' => 'Yüzde İndirim', 'fixed' => 'Sabit Tutar'],
    'returns_return_fees' => ['free' => 'Mağaza (Ücretsiz İade)', 'customer' => 'Müşteri'],
    'legal_import_charges_payer' => ['customer' => 'Müşteri (sipariş öncesi bildirilir, toplama dâhil değildir)', 'seller' => 'Mağaza (müşteriden ek bedel istenmez)'],
];
