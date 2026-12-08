<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->addEncrypted('integrations.ga4_measurement_id');
        $this->migrator->addEncrypted('integrations.gtm_container_id');
        $this->migrator->addEncrypted('integrations.meta_pixel_id');
        $this->migrator->addEncrypted('integrations.meta_capi_access_token');
        $this->migrator->add('integrations.instagram_enabled', false);
        $this->migrator->add('integrations.instagram_user_id');
        $this->migrator->addEncrypted('integrations.instagram_access_token');
        $this->migrator->add('integrations.instagram_cache_minutes', 60);
        $this->migrator->add('integrations.instagram_profile_url');
        $this->migrator->add('integrations.social_profiles', []);
        $this->migrator->add('integrations.merchant_center_id');
        $this->migrator->addEncrypted('integrations.merchant_api_credentials', []);
        $this->migrator->addEncrypted('integrations.merchant_feed_basic_auth', []);
        $this->migrator->add('integrations.ads_txt_lines');
        $this->migrator->add('integrations.e_invoice_driver');
        $this->migrator->addEncrypted('integrations.e_invoice_credentials', []);
        $this->migrator->addEncrypted('integrations.tcmb_evds_api_key');
        $this->migrator->add('integrations.ai_provider');
        $this->migrator->add('integrations.ai_model');
        $this->migrator->addEncrypted('integrations.ai_api_key');
    }
};
