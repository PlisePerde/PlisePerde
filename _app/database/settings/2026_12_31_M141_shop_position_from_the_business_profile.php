<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The shop's position is the pin of its Google Business Profile (owner's decision 19.12.2026): the seeded position was about 600 m away
 * from it. A position the owner has already changed in the panel is left alone.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('contact.latitude', static fn (mixed $value): mixed => $value === '40.868069' ? '40.8635072' : $value);
        $this->migrator->update('contact.longitude', static fn (mixed $value): mixed => $value === '29.301002' ? '29.2971337' : $value);
    }

    public function down(): void
    {
        $this->migrator->update('contact.latitude', static fn (mixed $value): mixed => $value === '40.8635072' ? '40.868069' : $value);
        $this->migrator->update('contact.longitude', static fn (mixed $value): mixed => $value === '29.2971337' ? '29.301002' : $value);
    }
};
