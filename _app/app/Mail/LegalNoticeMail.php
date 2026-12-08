<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\CustomerNotice;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A written notice the law or the data rights require about the customer's order, account or data request (IYS-02, IYS-03):
 * the order cannot be performed, an account deletion waits for open work, a data request could not be verified. All words come
 * from `lang/{locale}/customer_notices.php`.
 */
final class LegalNoticeMail extends ShopMail
{
    /**
     * @param  array<string, string>  $replace  values of the language lines
     */
    public function __construct(
        public readonly CustomerNotice $notice,
        public readonly string $language,
        public readonly array $replace = [],
        public readonly ?string $link = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('customer_notices.'.$this->notice->value.'.subject', $this->replace, $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.customer-notice', text: 'mail.customer-notice-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'heading' => __('customer_notices.'.$this->notice->value.'.heading', $this->replace, $this->language),
            'body' => __('customer_notices.'.$this->notice->value.'.body', $this->replace, $this->language),
            'link' => $this->link,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
