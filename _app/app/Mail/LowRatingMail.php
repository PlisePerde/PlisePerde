<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Staff alert for a low rating (YRM-19). Carries the rating, the kind and a panel link only: no review text and no personal data.
 */
final class LowRatingMail extends ShopMail
{
    public function __construct(private readonly int $rating, private readonly string $kind, private readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('admin.low_rating.title', ['rating' => $this->rating, 'kind' => __('admin.low_rating.kinds.'.$this->kind)]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.staff-alert', text: 'mail.staff-alert-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'title' => __('admin.low_rating.title', ['rating' => $this->rating, 'kind' => __('admin.low_rating.kinds.'.$this->kind)]),
            'open' => __('admin.low_rating.open'),
            'url' => $this->url,
        ]);
    }

    /** The shop's own notice is written in its main language. */
    #[\Override]
    protected function messageLocale(): string
    {
        return config()->string('store_pages.default_locale');
    }
}
