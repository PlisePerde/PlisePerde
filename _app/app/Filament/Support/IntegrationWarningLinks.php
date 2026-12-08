<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Data\Operations\IntegrationWarning;
use App\Filament\Pages\Settings\EInvoiceSettingsPage;
use App\Filament\Pages\Settings\MessagingSettingsPage;
use App\Filament\Pages\Settings\PaymentSettingsPage;
use App\Services\Operations\IntegrationWarnings;
use Filament\Pages\Page;

/**
 * The warnings the signed-in person can act on: each one with the settings screen that fixes it, and none for a screen
 * they may not open (blueprint admin-integration-warnings BP-IW03).
 */
final readonly class IntegrationWarningLinks
{
    private const array PAGES = [
        IntegrationWarning::PAYMENTS => PaymentSettingsPage::class,
        IntegrationWarning::MESSAGING => MessagingSettingsPage::class,
        IntegrationWarning::E_INVOICE => EInvoiceSettingsPage::class,
    ];

    public function __construct(private IntegrationWarnings $warnings) {}

    /**
     * @return list<array{message: string, url: string}>
     */
    public function forCurrentUser(): array
    {
        /** @var array<string, class-string<Page>> $pages */
        $pages = array_filter(self::PAGES, static fn (string $page): bool => $page::canAccess());

        if ($pages === []) {
            return [];
        }

        $lines = [];

        foreach ($this->warnings->all() as $warning) {
            if (isset($pages[$warning->area])) {
                $lines[] = ['message' => $warning->message, 'url' => $pages[$warning->area]::getUrl()];
            }
        }

        return $lines;
    }
}
