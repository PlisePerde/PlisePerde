<?php

declare(strict_types=1);

namespace App\Listeners\Settings;

use App\Settings\GeneralSettings;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * A changed dealer code prefix keeps the old one in the history by itself, so printed codes keep signing in (MUS-48). The current
 * prefix is never listed as a previous one, and no prefix is listed twice (PP -> XY -> PP). It runs for every writer of the
 * settings because it listens to the save itself.
 */
final class KeepDealerCodePrefixHistory
{
    public function handle(SavingSettings $event): void
    {
        $settings = $event->settings;

        if (! $settings instanceof GeneralSettings) {
            return;
        }

        $previous = $event->originalValues?->get('dealer_code_prefix');
        $current = (string) $event->properties->get('dealer_code_prefix', $settings->dealer_code_prefix);
        $history = (array) $event->properties->get('dealer_code_previous_prefixes', $settings->dealer_code_previous_prefixes);

        if (is_string($previous) && $previous !== '' && $previous !== $current) {
            $history[] = $previous;
        }

        $history = array_values(array_unique(array_filter(array_map(strval(...), $history), static fn (string $prefix): bool => $prefix !== '' && $prefix !== $current)));

        $event->properties->put('dealer_code_previous_prefixes', $history);
        $settings->dealer_code_previous_prefixes = $history;
    }
}
