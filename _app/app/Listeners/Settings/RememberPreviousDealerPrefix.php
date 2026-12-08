<?php

declare(strict_types=1);

namespace App\Listeners\Settings;

use App\Settings\GeneralSettings;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * When the dealer code prefix changes, the old one joins `general.dealer_code_previous_prefixes`, so codes dealers already
 * hold keep working at sign-in (settings-reference.md, ADR 0019).
 */
final class RememberPreviousDealerPrefix
{
    public function apply(SavingSettings $event): void
    {
        if (! $event->settings instanceof GeneralSettings) {
            return;
        }

        $old = $event->originalValues?->get('dealer_code_prefix');
        $new = $event->properties->get('dealer_code_prefix');

        if (! is_string($old) || $old === '' || ! is_string($new) || strcasecmp($old, $new) === 0) {
            return;
        }

        $previous = array_filter(
            [...(array) $event->properties->get('dealer_code_previous_prefixes', []), $old],
            static fn (mixed $prefix): bool => is_string($prefix) && strcasecmp($prefix, $new) !== 0,
        );
        $list = array_values(array_unique($previous));

        $event->properties->put('dealer_code_previous_prefixes', $list);
        $event->settings->dealer_code_previous_prefixes = $list;
    }
}
