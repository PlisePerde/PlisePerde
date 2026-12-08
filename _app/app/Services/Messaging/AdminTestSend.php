<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\SmsProvider;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * "Send test" (BLD-28, OTM-06): a template with invented sample data goes only to the signed-in admin's own address, in the chosen
 * language. It is marked as a test, so it is not written to the message log and not counted anywhere (OTM-06); the only trace
 * is one audit record naming who tested which template (T2-ICS-006), never the address or the text.
 */
final readonly class AdminTestSend
{
    public function __construct(private NotificationTemplates $templates, private SmsTemplates $sms, private SmsProviders $carriers, private AuditLogger $audit) {}

    public function send(User $admin, string $templateKey, string $locale): string
    {
        $mailable = $this->templates->make($templateKey, $locale);
        $mailable->withSymfonyMessage(static function ($message): void {
            $message->getHeaders()->addTextHeader('X-Test-Send', '1');
            $message->subject('[TEST] '.$message->getSubject());
        });
        Mail::to($admin->email)->send($mailable);
        $this->audit->record('messaging', 'template_test_sent', 'Template test sent to the staff member', ['template' => $templateKey, 'channel' => 'mail', 'locale' => $locale], null, $admin);

        return $admin->email;
    }

    /**
     * Whether the test can also go to the admin's own phone: a number is on the account and an SMS carrier is on.
     */
    public function canSendSms(User $admin): bool
    {
        return trim((string) $admin->phone) !== '' && $this->carriers->active() instanceof SmsProvider;
    }

    /**
     * The SMS text of a template with invented sample values, only to the signed-in admin's own number. Like every test
     * it is neither logged nor counted (OTM-06).
     *
     * @throws RuntimeException when the carrier does not take it
     */
    public function sendSms(User $admin, string $smsTemplateKey, string $locale): void
    {
        $carrier = $this->carriers->active() ?? throw new RuntimeException('No SMS carrier is switched on.');
        $result = $carrier->send((string) $admin->phone, '[TEST] '.$this->sms->sample($smsTemplateKey, $locale), 'test-'.bin2hex(random_bytes(8)));

        if (! $result->accepted) {
            throw new RuntimeException('The SMS carrier refused the test: '.$result->errorCode);
        }

        $this->audit->record('messaging', 'template_test_sent', 'Template test sent to the staff member', ['template' => $smsTemplateKey, 'channel' => 'sms', 'locale' => $locale], null, $admin);
    }
}
