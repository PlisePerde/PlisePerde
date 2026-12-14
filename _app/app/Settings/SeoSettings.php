<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class SeoSettings extends Settings
{
    /** @phpstan-var array<string, string> */
    public array $title_template;

    /** @phpstan-var array<string, string|array<string, string>> page type => one template for every language, or a template per language */
    public array $page_type_title_templates;

    /** @var array<string, int> page type => most kilobytes of HTML (CRW-14) */
    public array $html_budget_kilobytes;

    /** @phpstan-var array<string, string> */
    public array $default_meta_description;

    public ?string $default_og_image = null;

    /** @phpstan-var array<int|string, mixed> */
    public array $indexable_locales;

    public string $x_default_locale;

    public bool $markdown_mirrors_enabled;

    public bool $llms_txt_enabled;

    public ?string $google_site_verification = null;

    public ?string $bing_site_verification = null;

    public ?string $ahrefs_site_verification = null;

    public bool $indexnow_enabled;

    public string $local_business_type;

    public int $price_valid_days;

    /** @phpstan-var array<int|string, mixed> */
    public array $min_content_words;

    public bool $merchant_center_enabled;

    public int $merchant_feed_interval_hours;

    /** @phpstan-var array<int|string, mixed> custom_label_0…4 rules (App\Services\Merchant\MerchantCustomLabels) */
    public array $merchant_custom_labels;

    /** @phpstan-var array<int|string, mixed> names the shop used before a brand change; an override title containing one is reported */
    public array $previous_brand_names;

    public static function group(): string
    {
        return 'seo';
    }
}
