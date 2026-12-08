<?php

declare(strict_types=1);

namespace App\Listeners\Seo;

use App\Services\Seo\BusinessProfile\BusinessProfileReminder;
use App\Settings\ContactSettings;
use Illuminate\Support\Collection;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * A changed contact detail must also reach the Google Business Profile (AI-26).
 */
final readonly class RemindBusinessProfile
{
    public function __construct(private BusinessProfileReminder $reminder) {}

    public function handle(SavingSettings $event): void
    {
        // The first write of a group (installation) has no earlier values and nothing to copy.
        if (! $event->settings instanceof ContactSettings || ! $event->originalValues instanceof Collection) {
            return;
        }

        $before = $event->originalValues->all();

        $this->reminder->contactChanged($before, [...$before, ...$event->properties->all()]);
    }
}
