<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The header contact links (N-03), the payment marks of the footer and the order button (N-05, S-07), the footer blocks
 * (N-05) and closing the announcement bar (N-06).
 */
return new class extends SettingsMigration
{
    private const array DEFAULTS = [
        'appearance.header_contact_enabled' => true,
        'appearance.announcement_dismissible' => true,
        'appearance.footer_hours_enabled' => true,
        'appearance.footer_newsletter_enabled' => false,
        'appearance.payment_mark_media_ids' => [],
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            $this->migrator->add($key, $value);
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            $this->migrator->delete($key);
        }
    }
};
