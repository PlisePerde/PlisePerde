<?php

declare(strict_types=1);

namespace App\Mail;

use App\Services\Routing\TokenPageUrl;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The product the customer waited for is available again (OTM-23). Transactional (IYS-03).
 */
final class BackInStockMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $link, private readonly string $cancelToken) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.stock.available.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.stock-alert', text: 'mail.stock-alert-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'key' => 'available',
            'link' => $this->link,
            'cancelLink' => TokenPageUrl::url('stock_cancel', $this->language, $this->cancelToken),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
