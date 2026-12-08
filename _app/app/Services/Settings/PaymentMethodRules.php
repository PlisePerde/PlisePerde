<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Settings\PaymentSettings;

/**
 * A payment method is not offered without what it needs (CS-03), and the accounts customers pay into are shown masked,
 * old against new, before they change (CS-02).
 */
final readonly class PaymentMethodRules
{
    private const array SWITCHES = ['iyzico_enabled', 'paytr_enabled', 'bank_transfer_enabled', 'cash_on_delivery_enabled', 'whatsapp_order_enabled'];

    private const array CARD_KEYS = [
        'iyzico_enabled' => ['iyzico_api_key', 'iyzico_secret_key'],
        'paytr_enabled' => ['paytr_merchant_id', 'paytr_merchant_key', 'paytr_merchant_salt'],
    ];

    private const int SHOWN_ENDS = 4;

    public function __construct(private PaymentSettings $settings) {}

    /**
     * @param  list<string>  $changed
     * @param  array<string, mixed>  $submitted
     */
    public function refusal(array $changed, array $submitted): ?string
    {
        foreach (self::CARD_KEYS as $switch => $keys) {
            if (in_array($switch, $changed, true) && ($submitted[$switch] ?? false)) {
                // A key left blank on the form keeps the stored one.
                $missing = array_values(array_filter($keys, fn (string $key): bool => trim((string) (($submitted[$key] ?? '') ?: $this->settings->{$key})) === ''));

                if ($missing !== []) {
                    return (string) __('settings_rules.channel_incomplete', ['channel' => __('settings_fields.payments.'.$switch), 'fields' => implode(', ', array_map(static fn (string $key): string => (string) __('settings_fields.payments.'.$key), $missing))]);
                }
            }
        }

        $touchesTransfer = array_intersect(['bank_transfer_enabled', 'bank_transfer_accounts'], $changed) !== [];
        $enabled = (bool) ($submitted['bank_transfer_enabled'] ?? $this->settings->bank_transfer_enabled);

        return $touchesTransfer && $enabled && $this->accounts($submitted) === [] ? (string) __('settings_rules.transfer_without_account') : null;
    }

    /**
     * @param  list<string>  $changed
     * @param  array<string, mixed>  $submitted
     */
    public function confirmation(array $changed, array $submitted): ?string
    {
        $lines = $this->accountLines($changed, $submitted);

        if (array_intersect(self::SWITCHES, $changed) !== [] && ! array_any(self::SWITCHES, fn (string $switch): bool => (bool) ($submitted[$switch] ?? $this->settings->{$switch}))) {
            $lines[] = (string) __('settings_flow.no_payment_method');
        }

        return $lines === [] ? null : implode(' ', $lines);
    }

    /**
     * @param  list<string>  $changed
     * @param  array<string, mixed>  $submitted
     * @return list<string>
     */
    public function accountLines(array $changed, array $submitted): array
    {
        if (! in_array('bank_transfer_accounts', $changed, true)) {
            return [];
        }

        return [(string) __('settings_flow.accounts_changed', ['old' => $this->masked($this->settings->bank_transfer_accounts), 'new' => $this->masked($this->accounts($submitted))])];
    }

    /**
     * The rows of the form, whether they still carry the repeater's own keys or not.
     *
     * @param  array<string, mixed>  $submitted
     * @return list<array<array-key, mixed>>
     */
    private function accounts(array $submitted): array
    {
        $rows = $submitted['bank_transfer_accounts'] ?? $this->settings->bank_transfer_accounts;

        return array_values(array_filter((array) $rows, static fn (mixed $row): bool => is_array($row) && trim((string) ($row['iban'] ?? '')) !== ''));
    }

    /**
     * @param  array<mixed>  $accounts
     */
    private function masked(array $accounts): string
    {
        $shown = array_map(static function (mixed $row): string {
            $number = (string) preg_replace('/\s+/', '', (string) (is_array($row) ? ($row['iban'] ?? '') : ''));

            $row = is_array($row) ? $row : [];
            // The bank and the holder are part of what the customer is told to pay to, so a change of either must show in the old/new lines too (T2-AFAR-008).
            $owner = trim(implode(' · ', array_filter([trim((string) ($row['bank_name'] ?? '')), trim((string) ($row['account_holder'] ?? ''))], static fn (string $part): bool => $part !== '')));

            return ($owner === '' ? '' : $owner.' ').substr($number, 0, self::SHOWN_ENDS).'…'.substr($number, -self::SHOWN_ENDS).' ('.($row['currency_code'] ?? '').')';
        }, array_values($accounts));

        return $shown === [] ? (string) __('settings_flow.no_account') : implode(', ', $shown);
    }
}
