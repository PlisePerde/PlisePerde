<?php

declare(strict_types=1);

namespace App\Mail;

use App\Services\Routing\TokenPageUrl;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Double opt-in message of a stock notification (OTM-21). Transactional: no commercial content (IYS-03); carries the cancel link (OTM-25).
 */
final class BackInStockConfirmMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $confirmToken, private readonly string $cancelToken) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.stock.confirm.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.stock-alert', text: 'mail.stock-alert-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'key' => 'confirm',
            'link' => TokenPageUrl::url('stock_confirm', $this->language, $this->confirmToken),
            'cancelLink' => TokenPageUrl::url('stock_cancel', $this->language, $this->cancelToken),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
