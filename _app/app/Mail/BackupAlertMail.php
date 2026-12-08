<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Operator alert for a failed or unhealthy backup (BCK-05). Carries type and a shortened reason only: no password, no credentials.
 */
final class BackupAlertMail extends ShopMail
{
    /**
     * Kinds whose subject lives outside lang/{locale}/backup.php.
     */
    private const array TITLE_KEYS = ['drive_failed' => 'backup_drive.mail.failed'];

    public function __construct(private readonly string $kind, private readonly string $type, private readonly string $detail) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.backup-alert', text: 'mail.backup-alert-text', with: [
            // A backup fails most often because the database is unreachable: the alert must still be written then (Q-40).
            'brand' => rescue(static fn (): string => app(GeneralSettings::class)->brand_name, config()->string('app.name'), false),
            'title' => $this->title(),
            'detail' => $this->detail,
        ]);
    }

    private function title(): string
    {
        return __(self::TITLE_KEYS[$this->kind] ?? 'backup.mail.'.$this->kind, ['type' => $this->type]);
    }

    /** The shop's own notice is written in its main language. */
    #[\Override]
    protected function messageLocale(): string
    {
        return config()->string('store_pages.default_locale');
    }
}
