<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * Merchant custom labels (merchant-center.md §2), earlier brand names (brand-migration.md) and the values of the optional
 * Content-Signal / ai.txt signals (ai-llm.md AI-23). Labels and brand names start empty; the signals follow the "AI visible by
 * default" decision (AI-18) and stay off until `ai_bots.content_signal_enabled` is switched on.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.merchant_custom_labels', []);
        $this->migrator->add('seo.previous_brand_names', []);
        $this->migrator->add('ai_bots.content_signal_search', true);
        $this->migrator->add('ai_bots.content_signal_ai_input', true);
        $this->migrator->add('ai_bots.content_signal_ai_train', true);
    }
};
