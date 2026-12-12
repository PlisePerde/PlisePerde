<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Settings\MessagingSettings;

/**
 * What a channel still lacks at the moment it is switched on (CR-02). A secret left blank on the form keeps its stored value.
 */
final readonly class ChannelReadiness
{
    private const array REQUIRED = [
        // The sender address and name follow the contact e-mail and the brand when blank (TD-051), so only the server is required.
        'mail_enabled' => ['smtp_credentials'],
        'sms_enabled' => ['netgsm_username', 'netgsm_password', 'sms_sender_header'],
        'whatsapp_enabled' => ['whatsapp_business_account_id', 'whatsapp_phone_number_id', 'whatsapp_access_token'],
        'push_enabled' => ['apns_team_id', 'apns_key_id', 'apns_bundle_id', 'apns_private_key'],
    ];

    private const string ONLY_PROVIDER_WITH_ACCOUNT = 'netgsm';

    public function __construct(private MessagingSettings $settings) {}

    /**
     * @param  list<string>  $changed
     * @param  array<string, mixed>  $submitted
     */
    public function refusal(array $changed, array $submitted): ?string
    {
        foreach (self::REQUIRED as $switch => $fields) {
            if (! in_array($switch, $changed, true) || ! (bool) ($submitted[$switch] ?? false)) {
                continue;
            }

            if ($switch === 'sms_enabled' && (string) ($submitted['sms_provider'] ?? $this->settings->sms_provider) !== self::ONLY_PROVIDER_WITH_ACCOUNT) {
                continue;
            }

            $missing = array_values(array_filter($fields, fn (string $field): bool => $this->isBlank($field, $submitted[$field] ?? null)));

            if ($missing !== []) {
                return (string) __('settings_rules.channel_incomplete', [
                    'channel' => __('settings_fields.messaging.'.$switch),
                    'fields' => implode(', ', array_map(static fn (string $field): string => (string) __('settings_fields.messaging.'.$field), $missing)),
                ]);
            }
        }

        return null;
    }

    private function isBlank(string $field, mixed $typed): bool
    {
        if ($field === 'smtp_credentials') {
            $host = is_array($typed) ? ($typed['host'] ?? null) : null;

            return trim((string) ($host ?? $this->settings->smtp_credentials['host'] ?? '')) === '';
        }

        $keptSecret = in_array($field, MessagingSettings::encrypted(), true) && ($typed === null || $typed === '');
        $value = $keptSecret ? $this->settings->{$field} : $typed;

        return trim((string) $value) === '';
    }
}
