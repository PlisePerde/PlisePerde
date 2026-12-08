<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Data\Operations\IntegrationWarning;
use App\Services\Invoicing\Parasut\ParasutAccount;
use App\Services\Messaging\IysRestProvider;
use App\Settings\IntegrationSettings;
use App\Settings\MessagingSettings;
use App\Settings\PaymentSettings;

/**
 * What the staff must see about the outward services (ENT-08, ENT-19, integrations.md §4): a switched-on provider that is
 * still in test mode on a production installation, and one that is switched on without its account details. The
 * messages never carry a credential.
 */
final readonly class IntegrationWarnings
{
    public function __construct(private PaymentSettings $payments, private MessagingSettings $messaging, private IntegrationSettings $integrations, private ParasutAccount $parasut) {}

    /**
     * @return list<IntegrationWarning>
     */
    public function all(): array
    {
        return [...$this->testModes(), ...$this->unconfigured()];
    }

    /**
     * @return list<IntegrationWarning>
     */
    private function testModes(): array
    {
        if (! app()->isProduction()) {
            return [];
        }

        $inTest = [
            IntegrationWarning::PAYMENTS => ['iyzico' => $this->payments->iyzico_enabled && $this->payments->iyzico_mode !== LiveMode::LIVE, 'paytr' => $this->payments->paytr_enabled && $this->payments->paytr_mode !== LiveMode::LIVE],
            IntegrationWarning::MESSAGING => ['netgsm' => $this->usesNetgsm() && $this->messaging->netgsm_mode !== LiveMode::LIVE],
            IntegrationWarning::E_INVOICE => ['parasut' => $this->usesParasut() && $this->parasut->environment() !== 'production'],
        ];

        return $this->warnings($inTest, 'test_mode');
    }

    /**
     * @return list<IntegrationWarning>
     */
    private function unconfigured(): array
    {
        $missing = [
            IntegrationWarning::PAYMENTS => [
                'iyzico' => $this->payments->iyzico_enabled && $this->anyBlank($this->payments->iyzico_api_key, $this->payments->iyzico_secret_key),
                'paytr' => $this->payments->paytr_enabled && $this->anyBlank($this->payments->paytr_merchant_id, $this->payments->paytr_merchant_key, $this->payments->paytr_merchant_salt),
            ],
            IntegrationWarning::MESSAGING => [
                'netgsm' => $this->usesNetgsm() && $this->anyBlank($this->messaging->netgsm_username, $this->messaging->netgsm_password, $this->messaging->sms_sender_header),
                'whatsapp' => $this->messaging->whatsapp_enabled && $this->anyBlank($this->messaging->whatsapp_access_token, $this->messaging->whatsapp_phone_number_id),
                'iys' => $this->messaging->iys_enabled && $this->messaging->iys_provider === 'iys' && ! IysRestProvider::isConfigured($this->messaging),
            ],
            IntegrationWarning::E_INVOICE => ['parasut' => $this->usesParasut() && $this->anyBlank($this->parasut->value('client_id'), $this->parasut->value('client_secret'), $this->parasut->value('company_id'))],
        ];

        return $this->warnings($missing, 'unconfigured');
    }

    /**
     * @param  array<string, array<string, bool>>  $checks  area => provider => whether it applies
     * @return list<IntegrationWarning>
     */
    private function warnings(array $checks, string $kind): array
    {
        $warnings = [];

        foreach ($checks as $area => $providers) {
            foreach (array_keys(array_filter($providers)) as $provider) {
                $warnings[] = new IntegrationWarning($area, (string) __('integration_warnings.'.$kind, ['provider' => __('integration_warnings.providers.'.$provider)]));
            }
        }

        return $warnings;
    }

    private function usesNetgsm(): bool
    {
        return $this->messaging->sms_enabled && $this->messaging->sms_provider === 'netgsm';
    }

    private function usesParasut(): bool
    {
        return $this->integrations->e_invoice_driver === ParasutAccount::DRIVER;
    }

    private function anyBlank(?string ...$values): bool
    {
        return array_filter($values, static fn (?string $value): bool => trim((string) $value) === '') !== [];
    }
}
