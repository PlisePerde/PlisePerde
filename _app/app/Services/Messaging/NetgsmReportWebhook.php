<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\Operations\LiveMode;
use App\Settings\GeneralSettings;
use App\Settings\MessagingSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * Tells Netgsm where to send delivery reports (SMS API v3, `POST /sms/v3/webhooks/report` with `url` and one `headers` line,
 * `DELETE` to remove; an account holds one report webhook and a second registration answers 409). A fresh secret is made for
 * every registration and kept encrypted; Netgsm repeats it in the signature header of each report call. The header value may
 * hold no comma and no colon, so the secret is letters and digits only.
 */
final class NetgsmReportWebhook
{
    private const string PATH = '/sms/v3/webhooks/report';

    private const int SECRET_LENGTH = 48;

    private ?string $failure = null;

    public function __construct(private readonly NetgsmSmsProvider $netgsm, private readonly MessagingSettings $settings, private readonly GeneralSettings $general) {}

    /**
     * Why the last `register()` returned false, in words an operator can act on; null before any attempt or after a success.
     */
    public function failure(): ?string
    {
        return $this->failure;
    }

    /**
     * The public address Netgsm calls; built from the site URL of the settings, never from the current request.
     */
    public function url(): string
    {
        return rtrim($this->general->site_url, '/').route('webhooks.sms', ['provider' => $this->netgsm->code()], false);
    }

    /**
     * Replaces whatever report webhook the account has with ours; false when Netgsm cannot be reached or refuses.
     */
    public function register(): bool
    {
        $this->failure = null;

        if (LiveMode::refused($this->settings->netgsm_mode)) {
            $this->failure = 'the live mode is refused outside a production installation';

            return false;
        }

        if (blank($this->settings->netgsm_username) || blank($this->settings->netgsm_password)) {
            $this->failure = 'the Netgsm username or password is not set in the messaging settings';

            return false;
        }

        $secret = Str::random(self::SECRET_LENGTH);

        $removed = null;

        try {
            $removed = $this->netgsm->api()->delete(self::PATH);
            $response = $this->netgsm->api()->post(self::PATH, ['url' => $this->url(), 'headers' => config()->string('messaging.webhook_signature_header').': '.$secret]);
        } catch (ConnectionException) {
            $this->failure = 'Netgsm could not be reached (network or token request failed)';

            // The old registration may already be gone; its secret must not stay as if it still worked (RD-S3-015).
            if ($removed?->successful()) {
                $this->forgetSecret();
            }

            return false;
        }

        if ($response->status() !== HttpStatus::HTTP_CREATED) {
            $this->failure = 'Netgsm answered HTTP '.$response->status().' to the registration';

            if ($removed->successful()) {
                $this->forgetSecret();
            }

            return false;
        }

        $this->settings->netgsm_webhook_secret = $secret;
        $this->settings->save();

        return true;
    }

    /**
     * When the old registration was removed first (an account holds one) and the new one then failed, the old secret no longer belongs to any webhook: it is dropped
     * and the panel shows the webhook as not registered until a new attempt works.
     */
    private function forgetSecret(): void
    {
        $this->settings->netgsm_webhook_secret = null;
        $this->settings->save();
    }
}
