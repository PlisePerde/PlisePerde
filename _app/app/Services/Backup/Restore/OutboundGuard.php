<?php

declare(strict_types=1);

namespace App\Services\Backup\Restore;

use Spatie\LaravelSettings\Settings;

/**
 * BCK-11: a rehearsal may only run when every outbound switch listed in `ops.outbound` is closed.
 */
final class OutboundGuard
{
    /**
     * @return list<string> open switches as `Class.property`; empty means everything is closed
     */
    public function openSwitches(): array
    {
        /** @var array<class-string<Settings>, array<string, mixed>> $switches */
        $switches = config('ops.outbound');
        $open = [];

        foreach ($switches as $class => $properties) {
            $settings = app($class);

            foreach ($properties as $property => $closedValue) {
                if ($settings->{$property} !== $closedValue) {
                    $open[] = class_basename($class).'.'.$property;
                }
            }
        }

        return $open;
    }
}
