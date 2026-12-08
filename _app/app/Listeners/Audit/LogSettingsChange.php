<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Services\Audit\AuditLogger;
use App\Services\Audit\SettingsAuditScope;
use App\Services\Database\JsonDocument;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * Every settings change is recorded as old and new value; encrypted values only as "changed" (SET-06, AYR-07, AYR-11).
 */
final readonly class LogSettingsChange
{
    public function __construct(private AuditLogger $audit, private SettingsAuditScope $scope) {}

    public function record(SavingSettings $event): void
    {
        $settings = $event->settings::class;
        $encrypted = $settings::encrypted();
        $changes = [];

        foreach ($event->properties as $name => $new) {
            $old = $event->originalValues?->get($name);

            if (JsonDocument::same($old, $new) || $this->isFirstEmptyWrite($old, $new)) {
                continue;
            }

            $changes[$name] = in_array($name, $encrypted, true)
                ? AuditLogger::CHANGED
                : ['old' => $old, 'new' => $new];
        }

        if ($changes === []) {
            return;
        }

        $keys = array_map(static fn (string $name): string => $settings::group().'.'.$name, array_keys($changes));

        if ($this->scope->collect($keys)) {
            return;
        }

        $event = $this->scope->event();
        $this->audit->record('settings', $event, 'settings.'.$event, [
            ...$this->scope->console(),
            'group' => $settings::group(),
            'changes' => $changes,
        ]);
    }

    /**
     * A switch or list that was never stored and is saved as off or empty is the form echoing its default, not an edit (AYR-18).
     */
    private function isFirstEmptyWrite(mixed $old, mixed $new): bool
    {
        return $old === null && (in_array($new, [false, '', []], true));
    }
}
