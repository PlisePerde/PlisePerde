<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.title_template', [
            'tr' => '{title} | {brand}',
            'en' => '{title} | {brand}',
            'de' => '{title} | {brand}',
            'fr' => '{title} | {brand}',
            'nl' => '{title} | {brand}',
        ]);
        $this->migrator->add('seo.page_type_title_templates', []);
        $this->migrator->add('seo.default_meta_description', []);
        $this->migrator->add('seo.default_og_image');
        $this->migrator->add('seo.indexable_locales', ['tr', 'en', 'de', 'fr', 'nl']);
        $this->migrator->add('seo.x_default_locale', 'tr');
        $this->migrator->add('seo.markdown_mirrors_enabled', true);
        $this->migrator->add('seo.llms_txt_enabled', true);
        $this->migrator->add('seo.google_site_verification');
        $this->migrator->add('seo.bing_site_verification');
        $this->migrator->add('seo.indexnow_enabled', true);
        $this->migrator->add('seo.local_business_type', 'HomeGoodsStore');
        $this->migrator->add('seo.price_valid_days', 30);
        $this->migrator->add('seo.min_content_words', [
            'product' => 150,
            'category' => 250,
            'blog' => 600,
        ]);
        $this->migrator->add('seo.merchant_center_enabled', false);
        $this->migrator->add('seo.merchant_feed_interval_hours', 6);
    }
};
