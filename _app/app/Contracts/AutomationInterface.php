<?php

declare(strict_types=1);

namespace App\Contracts;

use Carbon\CarbonImmutable;

/**
 * One automation card of /admin/automation/ (OTM-01, OTM-02): what it is, whether it is on, and a run that sends whatever is due.
 * The kind is fixed in code and drives the consent check (BLD-30); the switch lives in `automations.{setting}_enabled`.
 */
interface AutomationInterface
{
    public function key(): string;

    /**
     * The `automation_key` this automation writes to `automation_runs` (the card's statistics read it).
     */
    public function runKey(): string;

    /**
     * `transactional`, `commercial` or `internal` (staff alert).
     */
    public function kind(): string;

    /**
     * @return list<string> `email`, `sms`, `whatsapp`, `panel`
     */
    public function channels(): array;

    /**
     * The settings property (without the `_enabled` suffix) that switches this automation on and off.
     */
    public function settingName(): string;

    /**
     * The e-mail template of the card's "send test" button; null when the card has none.
     */
    public function templateKey(): ?string;

    /**
     * Does what is due now and returns how many messages or alerts went out.
     */
    public function run(CarbonImmutable $now): int;
}
