<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The order of the social networks (14.12.2026, owner's decision): Facebook, Instagram, X, Pinterest, LinkedIn, YouTube, WhatsApp, then TikTok.
 * The strip above the header and the footer follow `integrations.social_order`; the address rows of the settings screen follow the same
 * order, so the profiles are stored in it too.
 */
return new class extends SettingsMigration
{
    private const array ORDER = ['facebook', 'instagram', 'x', 'pinterest', 'linkedin', 'youtube', 'whatsapp', 'tiktok'];

    public function up(): void
    {
        $this->migrator->update('integrations.social_order', static fn (): array => self::ORDER);
        $this->migrator->update('integrations.social_profiles', static function (mixed $profiles): array {
            $profiles = (array) $profiles;
            $sorted = [];

            foreach (self::ORDER as $network) {
                if (array_key_exists($network, $profiles)) {
                    $sorted[$network] = $profiles[$network];
                }
            }

            return $sorted + $profiles;
        });
    }

    public function down(): void {}
};
