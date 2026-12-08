<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * Review invitation (OTM-41). Never offers a discount, gift or any reward for a review (YRM-14). It always carries a one-click
 * opt-out from further invitations, in the footer and in the list headers (YRM-37).
 */
final class ReviewInviteMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $link, private readonly string $unsubscribeLink) {}

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeLink.'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.review_invite.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.review-invite', text: 'mail.review-invite-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'link' => $this->link,
            'unsubscribeLink' => $this->unsubscribeLink,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
