<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adds the limiters of the remaining public endpoints to the stored `security.rate_limits`, so staff can change them (SEC-17).
 */
return new class extends SettingsMigration
{
    private const array LIMITS = [
        'password_reset_ip' => ['max' => 10, 'decay_seconds' => 900],
        'email_verification' => ['max' => 10, 'decay_seconds' => 60],
        'storefront_actions' => ['max' => 60, 'decay_seconds' => 60],
        'merchant_feed' => ['max' => 60, 'decay_seconds' => 60],
        'token_page_view' => ['max' => 60, 'decay_seconds' => 60],
        'token_submit' => ['max' => 30, 'decay_seconds' => 60],
        'download' => ['max' => 30, 'decay_seconds' => 60],
        'review_photo' => ['max' => 120, 'decay_seconds' => 60],
        'livewire_upload' => ['max' => 60, 'decay_seconds' => 60],
    ];

    public function up(): void
    {
        $this->migrator->update('security.rate_limits', static function (mixed $limits): array {
            $limits = json_decode((string) json_encode($limits), true, 512, JSON_THROW_ON_ERROR);

            foreach (self::LIMITS as $name => $limit) {
                $limits[$name] ??= $limit;
            }

            return $limits;
        });
    }
};
