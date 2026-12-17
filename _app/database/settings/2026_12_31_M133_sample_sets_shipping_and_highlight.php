<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The fabric sample sets (ADR-0832): the shop decides whether samples ship free (on for now, user decision 17.12.2026), and the
 * header's highlighted "free sample" link leads to the category "Ücretsiz Numune Kumaşlar" instead of the old sample product.
 */
return new class extends SettingsMigration
{
    /** @var array<string, string> */
    private const array CATEGORY_PATHS = [
        'tr' => '/ucretsiz-numune-kumaslar/',
        'en' => '/en/free-sample-fabrics/',
        'de' => '/de/kostenlose-musterstoffe/',
        'fr' => '/fr/tissus-echantillons-gratuits/',
        'nl' => '/nl/gratis-staalstoffen/',
    ];

    public function up(): void
    {
        $this->migrator->add('shipping.sample_shipping_free', true);
        $this->migrator->update('appearance.header_highlight_link', static fn (mixed $links): array => self::CATEGORY_PATHS + (array) $links);
    }

    public function down(): void
    {
        $this->migrator->delete('shipping.sample_shipping_free');
    }
};
