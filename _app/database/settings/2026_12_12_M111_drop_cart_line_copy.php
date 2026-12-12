<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * The cart no longer offers "copy this line and change only the size": the link confused buyers (the product page opened with the
 * choices kept and no size), so the switch goes with it and the panel does not show a control that does nothing.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('cart.line_copy_enabled');
    }
};
