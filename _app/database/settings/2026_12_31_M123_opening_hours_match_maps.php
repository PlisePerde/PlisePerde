<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The weekly opening hours match the business profile on Google Maps (14.12.2026, owner's decision): Monday to Friday 08:00 to 18:00,
 * Saturday 10:00 to 18:00, Sunday 10:00 to 15:00. Special days (`contact.special_hours`) are left as they are.
 */
return new class extends SettingsMigration
{
    private const array WEEK = [
        'mon' => [['08:00', '18:00']],
        'tue' => [['08:00', '18:00']],
        'wed' => [['08:00', '18:00']],
        'thu' => [['08:00', '18:00']],
        'fri' => [['08:00', '18:00']],
        'sat' => [['10:00', '18:00']],
        'sun' => [['10:00', '15:00']],
    ];

    public function up(): void
    {
        $this->migrator->update('contact.opening_hours', static fn (): array => self::WEEK);
    }

    public function down(): void
    {
        $this->migrator->update('contact.opening_hours', static fn (): array => [...self::WEEK, 'sun' => []]);
    }
};
