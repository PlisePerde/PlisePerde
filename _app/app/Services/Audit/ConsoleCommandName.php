<?php

declare(strict_types=1);

namespace App\Services\Audit;

/**
 * The name of the Artisan command that is running, remembered from `CommandStarting` so audit records can name it.
 */
final class ConsoleCommandName
{
    /** @var list<string> */
    private array $stack = [];

    public function started(?string $command): void
    {
        $this->stack[] = (string) $command;
    }

    public function finished(): void
    {
        array_pop($this->stack);
    }

    public function current(): ?string
    {
        $command = end($this->stack);

        return $command === false || $command === '' ? null : $command;
    }
}
