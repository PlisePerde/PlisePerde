<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Contracts\MerchantApiClient;
use App\Data\Merchant\MerchantApiAccount;
use App\Exceptions\Merchant\MerchantApiException;
use App\Services\Invoicing\ProviderMessageRedactor;
use App\Settings\IntegrationSettings;

/**
 * Whether the stored Merchant API credentials work, without changing anything at Google: the client only reads one page of
 * products. The service account key and the provider's answer never leave this class; the message holds the HTTP status only.
 */
final readonly class MerchantConnectionCheck
{
    public function __construct(private MerchantApiClient $client, private IntegrationSettings $integrations) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function test(): array
    {
        $account = MerchantApiAccount::fromCredentials($this->integrations->merchant_api_credentials);

        if (! $account instanceof MerchantApiAccount) {
            return ['ok' => false, 'message' => (string) __('order_ops.connections.merchant_none')];
        }

        try {
            $this->client->ping($account);
        } catch (MerchantApiException $exception) {
            return ['ok' => false, 'message' => (string) __('order_ops.connections.merchant_failed', ['detail' => ProviderMessageRedactor::redact($exception->getMessage())])];
        }

        return ['ok' => true, 'message' => (string) __('order_ops.connections.merchant_ok')];
    }
}
