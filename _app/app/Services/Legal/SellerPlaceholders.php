<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Services\Privacy\Retention\RetentionPeriods;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\LegalSettings;
use App\Settings\RetentionSettings;
use App\Settings\ReturnSettings;

/**
 * The seller, site and period values of a legal text, read from the settings so no business data or day count is typed into a text (YSL-04, MSF-12).
 */
final readonly class SellerPlaceholders
{
    public function __construct(private GeneralSettings $general, private LegalSettings $legal, private ContactSettings $contact) {}

    /**
     * @return array<string, string> placeholder token (with braces) => plain-text value
     */
    public function values(): array
    {
        $address = implode(', ', array_filter([$this->contact->address_street, $this->contact->address_neighbourhood, $this->contact->address_district, $this->contact->address_city, $this->contact->address_postal_code]));

        return [
            '{seller.title}' => (string) $this->legal->company_title, '{seller.address}' => $address, '{seller.phone}' => $this->contact->phone_e164, '{seller.email}' => $this->contact->email,
            '{seller.kep}' => (string) $this->legal->kep_address, '{seller.mersis}' => (string) $this->legal->mersis_number, '{seller.tax_office}' => (string) $this->legal->tax_office,
            '{seller.tax_number}' => (string) $this->legal->tax_number, '{seller.trade_registry}' => (string) $this->legal->trade_registry_number,
            '{seller.eu_representative}' => implode(', ', array_filter([$this->legal->eu_representative_name, $this->legal->eu_representative_address, $this->legal->eu_representative_email])),
            '{seller.verbis}' => (string) $this->legal->verbis_number,
            '{site.name}' => $this->general->brand_name, '{site.url}' => $this->general->site_url,
            '{withdrawal.days}' => $this->withdrawalDays(),
            '{withdrawal.refund_days}' => (string) config()->integer('legal.periods.withdrawal_refund_days'),
            '{withdrawal.return_days}' => (string) config()->integer('legal.periods.withdrawal_return_days'),
            '{period.max_delivery_days}' => (string) $this->legal->max_performance_days,
            '{period.stockout_notice_days}' => (string) config()->integer('legal.periods.stockout_notice_days'),
            '{period.stockout_refund_days}' => (string) config()->integer('legal.periods.stockout_refund_days'),
            '{period.force_majeure_days}' => (string) config()->integer('legal.periods.force_majeure_days'),
        ] + $this->privacyPeriods();
    }

    /**
     * Retention periods and data-subject deadlines. A period the shop sets in the retention settings wins; the config value is
     * the statutory or recommended default (data-retention.md §2, Q-14, Q-67).
     *
     * @return array<string, string>
     */
    private function privacyPeriods(): array
    {
        $retention = app(RetentionSettings::class);
        $periods = app(RetentionPeriods::class);

        return [
            '{retention.records_years}' => (string) $periods->get('order_personal_data_retention_years'),
            '{retention.consent_proof_years}' => (string) $periods->get('consent_proof_retention_years'),
            '{retention.request_years}' => (string) $periods->get('request_retention_years'),
            '{retention.security_log_years}' => (string) config()->integer('legal.periods.security_log_retention_years'),
            '{privacy.response_days}' => (string) ($retention->privacy_request_response_days ?? config()->integer('privacy_requests.response_days')),
            '{privacy.complaint_days}' => (string) config()->integer('legal.periods.complaint_days'),
            '{privacy.complaint_limit_days}' => (string) config()->integer('legal.periods.complaint_limit_days'),
            '{privacy.minimum_age}' => (string) config()->integer('legal.periods.minimum_age'),
        ];
    }

    /**
     * Read only when a text is filled: this class is built on every page for the legal links, and the returns settings group is a
     * query the page does not otherwise need.
     */
    private function withdrawalDays(): string
    {
        return (string) (app(ReturnSettings::class)->withdrawal_days ?? config()->integer('legal.periods.minimum_withdrawal_days'));
    }
}
