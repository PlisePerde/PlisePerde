<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Automations\AutomationRegistry;
use App\Settings\AutomationSettings;
use Spatie\LaravelSettings\Events\SettingsSaved;

/**
 * An automation switched off on the settings page or by an import cancels its waiting steps like the switch on its card
 * does (OTM-07).
 */
final readonly class CancelStepsOfSwitchedOffAutomations
{
    public function __construct(private AutomationRegistry $registry) {}

    public function handle(SettingsSaved $event): void
    {
        if (! $event->settings instanceof AutomationSettings) {
            return;
        }

        foreach ($this->registry->all() as $automation) {
            if (! $this->registry->isOn($automation)) {
                $this->registry->cancelWaitingSteps($automation);
            }
        }
    }
}
