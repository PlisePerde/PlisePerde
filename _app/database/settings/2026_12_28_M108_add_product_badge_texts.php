<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The words of the two badges on a product page ("Made to Measure", "New") per language; an empty language keeps the language file's wording.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.made_to_measure_badge_text', []);
        $this->migrator->add('appearance.new_badge_text', []);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.made_to_measure_badge_text');
        $this->migrator->delete('appearance.new_badge_text');
    }
};
