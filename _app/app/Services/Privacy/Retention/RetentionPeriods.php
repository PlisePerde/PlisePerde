<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention;

use App\Settings\RetentionSettings;

/**
 * Every retention period in one place (RET-03): the shop's own setting wins, otherwise the recommended default of
 * `config/legal.php` that the legal texts also print, so a text and its purge can never disagree.
 */
final readonly class RetentionPeriods
{
    /** setting name => key in `legal.periods` */
    private const array DEFAULTS = [
        'order_personal_data_retention_years' => 'record_retention_years',
        'consent_proof_retention_years' => 'consent_proof_retention_years',
        'cookie_consent_retention_years' => 'cookie_consent_retention_years',
        'buyer_key_retention_months' => 'buyer_key_retention_months',
        'cod_refusal_retention_months' => 'cod_refusal_retention_months',
        'service_record_retention_years' => 'service_record_retention_years',
        'request_retention_years' => 'request_retention_years',
    ];

    public function __construct(private RetentionSettings $settings) {}

    public function get(string $setting): int
    {
        return $this->own($setting) ?? config()->integer('legal.periods.'.self::DEFAULTS[$setting]);
    }

    public function isSet(string $setting): bool
    {
        return $this->own($setting) !== null;
    }

    /** The day counsel confirmed the default periods; empty keeps every held-back category in dry run (RET-02). */
    public function confirmed(): bool
    {
        return filled($this->settings->lawyer_confirmed_on);
    }

    private function own(string $setting): ?int
    {
        $value = $this->settings->{$setting};

        return is_int($value) && $value > 0 ? $value : null;
    }
}
