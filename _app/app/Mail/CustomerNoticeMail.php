<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A short transactional notice to a customer about something that happened to their request or account (BLD-02 catalogue
 * "service_request_status", "question_answered", "review_replied"). The words come
 * from `lang/{locale}/notice_mail.php`; each notice is its own template, so the log and the panel can tell them apart.
 */
abstract class CustomerNoticeMail extends ShopMail
{
    /**
     * @param  array<string, string>  $values  the placeholders of the subject and the body
     * @param  string|null  $note  words a member of staff wrote for the customer
     */
    public function __construct(private readonly string $language, private readonly string $name, private readonly array $values, private readonly string $url, private readonly ?string $note = null) {}

    /**
     * The group of `notice_mail` this notice is written in.
     */
    abstract protected function textGroup(): string;

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('notice_mail.'.$this->textGroup().'.subject', $this->values, $this->language));
    }

    public function content(): Content
    {
        $brand = app(GeneralSettings::class)->brand_name;
        $body = (string) __('notice_mail.'.$this->textGroup().'.body', $this->values, $this->language);
        $note = trim((string) $this->note);

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $this->language, 'brand' => $brand,
            'heading' => __('notice_mail.'.$this->textGroup().'.subject', $this->values, $this->language),
            'greeting' => $this->name === '' ? '' : __('mail.common.hello', ['name' => $this->name], $this->language),
            'body' => $note === '' ? $body : $body.' '.$note,
            'url' => $this->url, 'button' => __('notice_mail.'.$this->textGroup().'.button', [], $this->language),
            'footer' => __('mail.common.footer', ['brand' => $brand], $this->language),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
