<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adds the named ceilings that used to be fixed numbers in code or routes to the stored `security.rate_limits` (GVN-06).
 */
return new class extends SettingsMigration
{
    private const array ADDED = [
        'login_ip' => ['max' => 20, 'decay_seconds' => 60],
        'otp_send_ip' => ['max' => 10, 'decay_seconds' => 600],
    ];

    public function up(): void
    {
        $this->migrator->update('security.rate_limits', static function (mixed $limits): array {
            $limits = json_decode((string) json_encode($limits), true, 512, JSON_THROW_ON_ERROR);

            return $limits + self::ADDED;
        });
    }
};
