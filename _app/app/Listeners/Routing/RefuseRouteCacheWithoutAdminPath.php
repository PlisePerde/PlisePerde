<?php

declare(strict_types=1);

namespace App\Listeners\Routing;

use App\Services\Routing\AdminPath;
use Illuminate\Console\Events\CommandStarting;
use RuntimeException;

/**
 * YON-21: a deploy must not freeze the default admin path into the route cache because the setting could not be read. On a live
 * shop the commands that write the cache stop with an error instead.
 */
final readonly class RefuseRouteCacheWithoutAdminPath
{
    private const array COMMANDS = ['route:cache', 'optimize'];

    public function __construct(private AdminPath $adminPath) {}

    public function handle(CommandStarting $event): void
    {
        if (in_array($event->command, self::COMMANDS, true) && app()->isProduction() && ! $this->adminPath->isReadable()) {
            throw new RuntimeException('security.admin_path cannot be read; the route cache is not written with the default admin path (YON-21).');
        }
    }
}
