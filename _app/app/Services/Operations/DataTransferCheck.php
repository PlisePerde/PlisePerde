<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\PaymentMethod;
use App\Services\Localization\Locales;
use App\Services\Payments\EnabledCardMethod;
use App\Settings\BackupSettings;
use App\Settings\IntegrationSettings;
use App\Settings\LegalSettings;
use App\Settings\MessagingSettings;
use App\Settings\SecuritySettings;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\DB;

/**
 * Launch gate for KVG-22/KVG-23: every switched-on integration that receives personal data needs a transfer record (mechanism
 * and agreement date) that names the published privacy notice version listing it, so a new integration cannot go live ahead
 * of the notice.
 */
final readonly class DataTransferCheck
{
    public function __construct(
        private LegalSettings $legal,
        private IntegrationSettings $integrations,
        private MessagingSettings $messaging,
        private SecuritySettings $security,
        private BackupSettings $backup,
        private SeoSettings $seo,
        private EnabledCardMethod $card,
        private Locales $locales,
    ) {}

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        $records = array_column($this->legal->data_transfers, null, 'integration');
        $notice = null;
        $problems = [];

        foreach ($this->switchedOn() as $integration) {
            $record = $records[$integration] ?? null;

            if ($record === null || $record['mechanism'] === '' || $record['agreement_date'] === '') {
                $problems[] = "Integration \"{$integration}\" is switched on without a transfer record (legal.data_transfers, KVG-23).";
            } elseif ($record['notice_version'] < 1 || $record['notice_version'] > ($notice ??= $this->publishedNoticeVersion())) {
                $problems[] = "Integration \"{$integration}\" names privacy notice version {$record['notice_version']}, which is not published (published: {$notice}); update the notice first (KVG-22).";
            }
        }

        return $problems;
    }

    private function publishedNoticeVersion(): int
    {
        return (int) DB::table('legal_document_versions as v')->join('legal_documents as d', 'd.id', '=', 'v.legal_document_id')
            ->where('d.code_key', 'kvkk_notice')->where('v.status', 'published')->where('v.locale', $this->locales->default()->code)->max('v.version_no');
    }

    /**
     * @return list<string>
     */
    private function switchedOn(): array
    {
        $filled = static fn (?string ...$values): bool => array_any($values, static fn (?string $value): bool => trim((string) $value) !== '');

        return array_keys(array_filter([
            'payment' => $this->card->current() instanceof PaymentMethod,
            'google_analytics' => $filled($this->integrations->ga4_measurement_id, $this->integrations->gtm_container_id),
            'meta' => $filled($this->integrations->meta_pixel_id, $this->integrations->meta_capi_access_token),
            'google_merchant' => $this->seo->merchant_center_enabled,
            'ai' => $filled($this->integrations->ai_provider),
            'e_invoice' => $filled($this->integrations->e_invoice_driver),
            'sms' => $this->messaging->sms_enabled,
            'turnstile' => $this->security->turnstile_enabled,
            'google_drive' => $this->backup->drive_enabled,
        ]));
    }
}
