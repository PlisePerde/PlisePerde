<?php

declare(strict_types=1);

namespace App\Mail;

use App\Filament\Customer\Pages\PersonalData;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\SiteUrl;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells a member that the data export is ready; the download sits behind their login (MUS-83, MUS-89). Transactional.
 */
final class PersonalDataReadyMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly int $hours) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.privacy.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.personal-data-ready', text: 'mail.personal-data-ready-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'hours' => $this->hours,
            'url' => SiteUrl::fromAppUrl(PersonalData::getUrl(panel: app(CustomerPanelPaths::class)->panelId($this->language))),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
