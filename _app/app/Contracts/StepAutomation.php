<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Automations\AutomationStep;
use App\Exceptions\Messaging\DeliveryDeferredException;
use App\Exceptions\Messaging\PermanentDeliveryException;
use Carbon\CarbonImmutable;

/**
 * An automation built from steps the engine can claim, check, gate, deliver and retry (OTM-03, OTM-04, OTM-16).
 */
interface StepAutomation extends AutomationInterface
{
    /**
     * Every step that is due at $now, including steps whose earlier delivery failed (the engine decides whether to retry).
     *
     * @return iterable<AutomationStep>
     */
    public function dueSteps(CarbonImmutable $now): iterable;

    /**
     * The condition re-check after the delay (OTM-03): false means the step is skipped.
     */
    public function stillApplies(AutomationStep $step): bool;

    /**
     * Sends the step.
     *
     * @throws PermanentDeliveryException when a retry cannot help
     * @throws DeliveryDeferredException when quiet hours began after the engine's own check
     */
    public function deliver(AutomationStep $step): void;
}
