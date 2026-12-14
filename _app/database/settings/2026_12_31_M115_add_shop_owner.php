<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The company that owns the shop and makes its products (13.12.2026): the footer names it under the tax line and the structured data
 * states it as the shop's parent organisation. The shop's own name stays the brand name everywhere else. The starting values are the
 * owner's; they are changed in the general settings.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.owner_name', 'FENETRE Systems');
        $this->migrator->add('general.owner_url', 'https://www.fenetresystems.com');
        $this->migrator->add('general.owner_legal_name', 'FENETRE - Plise Sineklik ve Plise Perde Sistemleri San. ve Tic. Ltd. Şti.');
    }

    public function down(): void
    {
        $this->migrator->delete('general.owner_name');
        $this->migrator->delete('general.owner_url');
        $this->migrator->delete('general.owner_legal_name');
    }
};
