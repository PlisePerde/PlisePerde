<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class LegalSettings extends Settings
{
    public ?string $company_title = null;

    public ?string $tax_office = null;

    public ?string $tax_number = null;

    public ?string $mersis_number = null;

    public ?string $trade_registry_number = null;

    /** @phpstan-var array<string, string> */
    public array $chamber_name;

    public ?string $etbis_code = null;

    public ?string $etbis_verification_url = null;

    public ?string $etbis_badge_image = null;

    public ?string $kep_address = null;

    public bool $show_tax_id_in_schema;

    public int $cookie_consent_version;

    public ?int $cookie_consent_ttl_days = null;

    public int $export_link_ttl_hours;

    public ?string $eu_representative_name = null;

    public ?string $eu_representative_address = null;

    public ?string $eu_representative_email = null;

    /**
     * The official legal guarantee notice per language: locale => media id (H-02, Regulation (EU) 2025/1960).
     *
     * @var array<string, int>
     */
    public array $guarantee_notice_media_ids;

    /** @phpstan-var array<string, string> cookies of outside services, one per line per language: name | provider | purpose | duration */
    public array $additional_cookies;

    public ?string $verbis_number = null;

    /** The manufacturer's name and postal address, shown on product pages when set (MSF-51). */
    public ?string $product_manufacturer = null;

    public ?string $product_manufacturer_email = null;

    public ?string $product_safety_operator_name = null;

    public ?string $product_safety_operator_address = null;

    public ?string $product_safety_operator_email = null;

    public int $max_performance_days;

    /** Who pays import duties of a delivery abroad: an ImportChargesPayer value. */
    public string $import_charges_payer;

    /**
     * The transfer record per integration that receives personal data (KVG-23): mechanism, agreement date and the privacy
     * notice version that names the recipient.
     *
     * @phpstan-var list<array{integration: string, mechanism: string, agreement_date: string, notice_version: int}>
     */
    public array $data_transfers;

    public static function group(): string
    {
        return 'legal';
    }
}
