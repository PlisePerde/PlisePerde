<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\OutboxHandler;
use App\Services\Operations\MemoryLimit;
use App\Services\Outbox\OutboxRelay;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('outbox:relay')]
#[Description('Publish pending outbox messages to their handlers')]
final class OutboxRelayCommand extends Command
{
    public function handle(OutboxRelay $relay, MemoryLimit $memory): int
    {
        $memory->atLeast(config()->string('outbox.memory_limit'));

        $handlers = [];

        foreach (config()->array('outbox.handlers') as $topic => $class) {
            $handler = app((string) $class);

            if (! $handler instanceof OutboxHandler) {
                $this->components->error("Outbox topic '{$topic}': {$class} does not implement ".OutboxHandler::class.'; its messages are not published.');

                return self::FAILURE;
            }

            $handlers[(string) $topic] = $handler;
        }

        $this->components->info("Published {$relay->run($handlers, config()->integer('outbox.batch_size'))} messages.");

        return self::SUCCESS;
    }
}
