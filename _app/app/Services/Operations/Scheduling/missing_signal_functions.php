<?php

declare(strict_types=1);

/*
 * Some hostings load the pcntl extension but disable its functions (ADR-0859). The framework asks for the extension only and then calls
 * them, which stopped every scheduled job and queue worker. These stand-ins do nothing: without signals a stopped process leaves its
 * lock to expire by itself. Loaded by AppServiceProvider only where the real functions are missing.
 */

namespace Illuminate\Console\Scheduling {
    function pcntl_async_signals(?bool $enable = null): bool
    {
        return false;
    }

    function pcntl_signal(int $signal, mixed $handler, bool $restart_syscalls = true): bool
    {
        return false;
    }
}

namespace Illuminate\Queue {
    function pcntl_async_signals(?bool $enable = null): bool
    {
        return false;
    }

    function pcntl_signal(int $signal, mixed $handler, bool $restart_syscalls = true): bool
    {
        return false;
    }

    function pcntl_alarm(int $seconds): int
    {
        return 0;
    }
}
