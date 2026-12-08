<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class RetentionSettings extends Settings
{
    public ?int $privacy_request_response_days = null;

    public string $purge_schedule;

    public ?int $consent_proof_retention_years = null;

    public ?int $installation_photo_retention_months = null;

    public ?int $dealer_application_retention_years = null;

    public ?int $order_personal_data_retention_years = null;

    /** The date (YYYY-MM-DD) counsel confirmed the default periods; empty keeps held-back categories in dry run (RET-02). */
    public ?string $lawyer_confirmed_on = null;

    public ?int $cookie_consent_retention_years = null;

    public ?int $buyer_key_retention_months = null;

    public ?int $cod_refusal_retention_months = null;

    public ?int $service_record_retention_years = null;

    public ?int $request_retention_years = null;

    public static function group(): string
    {
        return 'retention';
    }
}
