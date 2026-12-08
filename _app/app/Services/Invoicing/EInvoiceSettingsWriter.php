<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Services\Invoicing\Parasut\SafeDownloadAddress;
use App\Settings\IntegrationSettings;
use Illuminate\Validation\ValidationException;

/**
 * Writes the integrator choice and its credentials into the encrypted settings. Submitted values are merged over the
 * stored ones: a blank secret keeps what is stored and the refresh token, which only the OAuth steps write, is never
 * touched from a form. Changing the API client or the environment drops the refresh token, because it belongs to them.
 */
final readonly class EInvoiceSettingsWriter
{
    private const array SECRET_KEYS = ['client_secret'];

    private const array FORM_KEYS = ['company_id', 'client_id', 'client_secret', 'environment', 'api_base_url', 'e_invoice_scenario', 'shipment_title', 'shipment_vkn'];

    private const array ACCOUNT_KEYS = ['client_id', 'environment'];

    public function __construct(private IntegrationSettings $integrations, private InvoiceProviders $providers) {}

    /**
     * @param  array<int|string, mixed>  $credentials
     */
    public function save(?string $driver, array $credentials): void
    {
        $address = is_scalar($credentials['api_base_url'] ?? null) ? trim((string) $credentials['api_base_url']) : '';

        if ($address !== '' && ! (new SafeDownloadAddress)->allows($address)) {
            throw ValidationException::withMessages(['data.parasut.api_base_url' => __('e_invoice_validation.api_base_url_unsafe')]);
        }

        $this->integrations->e_invoice_driver = $driver !== null && in_array($driver, $this->providers->selectable(), true) ? $driver : null;
        $stored = $this->integrations->e_invoice_credentials;
        $merged = $stored;

        foreach (self::FORM_KEYS as $key) {
            if (! array_key_exists($key, $credentials)) {
                continue;
            }

            $value = is_scalar($credentials[$key]) ? trim((string) $credentials[$key]) : '';

            if ($value === '' && in_array($key, self::SECRET_KEYS, true)) {
                continue;
            }

            if ($value === '') {
                unset($merged[$key]);

                continue;
            }

            $merged[$key] = $value;
        }

        foreach (self::ACCOUNT_KEYS as $key) {
            if (($merged[$key] ?? null) !== ($stored[$key] ?? null) && isset($stored[$key])) {
                unset($merged['refresh_token']);
            }
        }

        $this->integrations->e_invoice_credentials = $merged;
        $this->integrations->save();
    }
}
