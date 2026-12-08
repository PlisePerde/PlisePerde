<?php

declare(strict_types=1);

namespace App\Mail;

use App\Data\Automations\RecoveryCode;
use App\Services\Automations\RecoveryOfferText;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * Reminder that a cart is waiting (OTM-30), with the one-time code of the series when there is one (ADR-0074). Commercial (IYS-01): it carries the unsubscribe link and the one-click header.
 */
final class AbandonedCartMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $link, private readonly string $unsubscribeLink, private readonly ?RecoveryCode $code = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.abandoned_cart.subject', [], $this->language));
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeLink.'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.abandoned-cart', text: 'mail.abandoned-cart-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'link' => $this->link,
            'unsubscribeLink' => $this->unsubscribeLink,
            'codeLine' => $this->code instanceof RecoveryCode ? $this->codeLine($this->code) : null,
        ]);
    }

    private function codeLine(RecoveryCode $code): string
    {
        $offer = app(RecoveryOfferText::class);

        return __('mail.abandoned_cart.code_line', ['code' => $code->code, 'value' => $offer->value($code, $this->language), 'until' => $offer->until($code, $this->language)], $this->language);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
