<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Q-110 closed: one recipient gets at most 2 commercial automated messages a day unless the setting says otherwise. A value
     * already typed into the panel is kept; emptying the field in the panel later switches the limit off again.
     */
    public function up(): void
    {
        $this->migrator->update('messaging.daily_automated_message_cap', static fn (?int $cap): int => $cap ?? 2);
    }
};
