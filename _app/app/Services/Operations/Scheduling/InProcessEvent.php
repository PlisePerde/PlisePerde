<?php

declare(strict_types=1);

namespace App\Services\Operations\Scheduling;

use Illuminate\Console\Application;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Container\Container;

/**
 * A scheduled command that runs inside the `schedule:run` process, for a hosting that does not let PHP start another process
 * (ADR-0859). There is no background on such a server: what was meant for it runs after the short commands (InProcessSchedule).
 */
final class InProcessEvent extends Event
{
    private bool $isLong = false;

    /**
     * @return $this
     */
    #[\Override]
    public function runInBackground()
    {
        $this->isLong = true;

        return $this;
    }

    public function isLong(): bool
    {
        return $this->isLong;
    }

    /**
     * @param  Container  $container
     */
    #[\Override]
    protected function execute($container): int
    {
        // Every command used to start with a fresh process; the values kept for one request or job must not pass to the next one.
        $container->forgetScopedInstances();

        return $container->make(Kernel::class)->call($this->artisanLine());
    }

    /**
     * The command without the PHP binary and the artisan file in front of it.
     */
    private function artisanLine(): string
    {
        return trim(substr((string) $this->command, strlen(Application::formatCommandString(''))));
    }
}
