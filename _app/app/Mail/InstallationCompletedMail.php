<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Appointment;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * "Your installation is complete" with a link to share how it went (CK-028). A service notice about a visit that has just ended, so
 * it is transactional and carries no offer and no reward for the answer (YRM-14). The satisfaction link is left out for a person who
 * opted out of review requests.
 */
final class InstallationCompletedMail extends ShopMail
{
    public function __construct(private readonly Appointment $appointment, private readonly ?string $satisfactionLink) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('optional_mail.installation.subject', [], $this->appointment->locale));
    }

    public function content(): Content
    {
        $locale = $this->appointment->locale;
        $body = __('optional_mail.installation.body', [], $locale);

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $locale, 'brand' => app(GeneralSettings::class)->brand_name, 'name' => $this->appointment->contact_name,
            'heading' => __('optional_mail.installation.heading', [], $locale),
            'greeting' => __('mail.appointment.hello', ['name' => $this->appointment->contact_name], $locale),
            'body' => $this->satisfactionLink === null ? $body : $body.' '.__('optional_mail.installation.satisfaction', [], $locale),
            'url' => $this->satisfactionLink, 'button' => __('optional_mail.installation.action', [], $locale),
            'footer' => __('optional_mail.installation.footer', ['brand' => app(GeneralSettings::class)->brand_name], $locale),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->appointment->locale;
    }
}
