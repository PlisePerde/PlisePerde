<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Contracts\AutomationInterface;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Puts an automation that already has its own runner (abandoned cart, review invite, back in stock, low stock) on the same card
 * list as the engine-driven ones, without rewriting what works. The runner decides everything; the card only describes and starts it.
 */
final readonly class RunnerAutomation implements AutomationInterface
{
    /**
     * @param  list<string>  $channels
     * @param  Closure(CarbonImmutable): int  $runner
     */
    public function __construct(
        private string $key,
        private string $runKey,
        private string $kind,
        private array $channels,
        private string $settingName,
        private ?string $templateKey,
        private Closure $runner,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function runKey(): string
    {
        return $this->runKey;
    }

    public function kind(): string
    {
        return $this->kind;
    }

    public function channels(): array
    {
        return $this->channels;
    }

    public function settingName(): string
    {
        return $this->settingName;
    }

    public function templateKey(): ?string
    {
        return $this->templateKey;
    }

    public function run(CarbonImmutable $now): int
    {
        return ($this->runner)($now);
    }
}
