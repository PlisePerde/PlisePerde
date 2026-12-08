<?php

declare(strict_types=1);

use Illuminate\Contracts\Encryption\DecryptException;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * S5-077 (ADR 0079): the GA4, GTM and Meta pixel ids are printed in every page's markup, so they are not secrets; kept encrypted they
 * were skipped by the brand-migration export. Stored values are decrypted in place (a value that is already plain stays as it is);
 * the Meta Conversions API token stays encrypted.
 */
return new class extends SettingsMigration
{
    private const array PROPERTIES = ['integrations.ga4_measurement_id', 'integrations.gtm_container_id', 'integrations.meta_pixel_id'];

    public function up(): void
    {
        foreach (self::PROPERTIES as $property) {
            $this->migrator->update($property, static function (mixed $payload): mixed {
                if (! is_string($payload)) {
                    return $payload;
                }

                try {
                    return decrypt($payload);
                } catch (DecryptException) {
                    return $payload;
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::PROPERTIES as $property) {
            $this->migrator->update($property, static fn (mixed $payload): mixed => is_string($payload) ? encrypt($payload) : $payload);
        }
    }
};
