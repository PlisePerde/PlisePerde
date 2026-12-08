<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Exceptions\Invoicing\InvoiceException;
use App\Services\Operations\LiveMode;
use App\Settings\IntegrationSettings;

/**
 * The Paraşüt account as stored in the encrypted `integrations.e_invoice_credentials` setting: which company, which API
 * client, which environment. Hosts come from `config/invoicing.php`; nothing about the account lives in code.
 */
final readonly class ParasutAccount
{
    public const string DRIVER = 'parasut';

    private const string DEFAULT_ENVIRONMENT = 'production';

    public function __construct(private IntegrationSettings $integrations) {}

    public function value(string $key): ?string
    {
        $value = $this->integrations->e_invoice_credentials[$key] ?? null;

        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    public function companyId(): string
    {
        return $this->value('company_id') ?? throw InvoiceException::integrator('Paraşüt company id is missing.');
    }

    public function environment(): string
    {
        $environment = $this->value('environment') ?? self::DEFAULT_ENVIRONMENT;

        return array_key_exists($environment, config()->array('invoicing.parasut.environments')) ? $environment : self::DEFAULT_ENVIRONMENT;
    }

    /**
     * The API host. The staging host is not in Paraşüt's public documents, so staging needs it typed into the settings.
     */
    public function apiBaseUrl(): string
    {
        $this->assertEnvironmentAllowed();

        $url = $this->value('api_base_url') ?? config('invoicing.parasut.environments.'.$this->environment().'.api_base_url');

        if (! is_string($url) || $url === '') {
            throw InvoiceException::integrator('Paraşüt API address for the '.$this->environment().' environment is not set.');
        }

        if (! (new SafeDownloadAddress)->allows($url)) {
            throw InvoiceException::integrator('The Paraşüt API address must be a public https address without credentials.');
        }

        return rtrim($url, '/');
    }

    public function authorizeUrl(): string
    {
        return $this->identityBaseUrl().config()->string('invoicing.parasut.authorize_path');
    }

    public function tokenUrl(): string
    {
        return $this->identityBaseUrl().config()->string('invoicing.parasut.token_path');
    }

    public function scenario(): string
    {
        $scenario = $this->value('e_invoice_scenario');

        return in_array($scenario, config()->array('invoicing.parasut.scenarios'), true) ? (string) $scenario : config()->string('invoicing.parasut.default_scenario');
    }

    /**
     * Keeps the refresh token Paraşüt returned last; every refresh may rotate it.
     */
    public function storeRefreshToken(string $refreshToken): void
    {
        $this->integrations->e_invoice_credentials = [...$this->integrations->e_invoice_credentials, 'refresh_token' => $refreshToken];
        $this->integrations->save();
    }

    /**
     * Identifies the account in cache keys without exposing it.
     */
    public function fingerprint(): string
    {
        return hash('sha256', $this->environment().'|'.$this->value('client_id').'|'.$this->value('company_id'));
    }

    /**
     * ENT-08: the production environment issues real tax documents, so only a production installation may call it.
     */
    private function assertEnvironmentAllowed(): void
    {
        if ($this->environment() === self::DEFAULT_ENVIRONMENT && LiveMode::refused(LiveMode::LIVE)) {
            throw InvoiceException::integrator('The Paraşüt production environment is refused outside production; choose staging.');
        }
    }

    private function identityBaseUrl(): string
    {
        $this->assertEnvironmentAllowed();

        return rtrim(config()->string('invoicing.parasut.environments.'.$this->environment().'.identity_base_url'), '/');
    }
}
