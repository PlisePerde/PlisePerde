<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * B-002: lets the manager turn the "no recipe" warning on the production start dialog into a block. Off by default (warning only).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('production.block_start_without_recipe', false);
    }

    public function down(): void
    {
        $this->migrator->delete('production.block_start_without_recipe');
    }
};
