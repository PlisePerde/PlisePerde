<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A one-time sign-in or verification code by e-mail (CP-11). Transactional; no unsubscribe link, as for every OTP (BLD-32).
 */
final class OtpCodeMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $code, private readonly int $minutes, private readonly ?string $link = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.otp.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.otp-code', text: 'mail.otp-code-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'code' => $this->code,
            'minutes' => $this->minutes,
            'link' => $this->link,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
