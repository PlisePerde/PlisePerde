<?php

declare(strict_types=1);

namespace App\Services\Audit;

use Closure;

/**
 * How the settings changes of one operation are written to the audit log (settings-system.md section 7). By default every
 * saved group writes its own `settings.updated` record; an import collects them into one `settings.imported` record with the
 * list of keys, and the console recovery is recorded as `settings.recovered`.
 */
final class SettingsAuditScope
{
    public const string UPDATED = 'updated';

    public const string IMPORTED = 'imported';

    public const string RECOVERED = 'recovered';

    private string $event = self::UPDATED;

    /** @var list<string>|null "group.name" keys gathered while a single summary record is wanted */
    private ?array $collected = null;

    public function event(): string
    {
        return $this->event;
    }

    /**
     * Takes the keys of one group change over when a summary is being gathered; false means the caller writes the record itself.
     *
     * @param  list<string>  $keys
     */
    public function collect(array $keys): bool
    {
        if ($this->collected === null) {
            return false;
        }

        $this->collected = [...$this->collected, ...$keys];

        return true;
    }

    /**
     * One `settings.imported` record for everything the callback saves; nothing is written when it throws or changes nothing.
     *
     * @param  Closure(): void  $callback
     */
    public function asImport(Closure $callback): void
    {
        $this->collected = [];

        try {
            $callback();
            $keys = $this->collected;
        } finally {
            $this->collected = null;
        }

        if ($keys !== []) {
            app(AuditLogger::class)->record('settings', self::IMPORTED, 'settings.'.self::IMPORTED, [...$this->console(), 'keys' => $keys]);
        }
    }

    /**
     * @param  Closure(): void  $callback
     */
    public function asRecovery(Closure $callback): void
    {
        $this->event = self::RECOVERED;

        try {
            $callback();
        } finally {
            $this->event = self::UPDATED;
        }
    }

    /**
     * The command a console change came from, because nobody is signed in there (AYR-11: the actor is a person or a command).
     *
     * @return array{command?: string}
     */
    public function console(): array
    {
        $command = app(ConsoleCommandName::class)->current();

        return $command === null ? [] : ['command' => $command];
    }
}
