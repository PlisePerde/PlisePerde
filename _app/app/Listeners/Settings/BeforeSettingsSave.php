<?php

declare(strict_types=1);

namespace App\Listeners\Settings;

use App\Listeners\Audit\LogSettingsChange;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * The one listener of a settings save, so the order is fixed: refuse invalid values, add what the system maintains itself,
 * and only then write the audit record of exactly what will be stored.
 */
final readonly class BeforeSettingsSave
{
    public function __construct(private GuardSettingValues $guard, private RememberPreviousDealerPrefix $dealerPrefix, private LogSettingsChange $audit) {}

    public function handle(SavingSettings $event): void
    {
        $this->guard->check($event);
        $this->dealerPrefix->apply($event);
        $this->audit->record($event);
    }
}
